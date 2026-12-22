# Connect your internet source to MikroTik and serve PPPoE customers

This guide shows how to connect an upstream internet service to a MikroTik RouterOS 7 router, pass it through a customer access network, and connect the router to the NetBill billing app.

![Network connection diagram showing the ISP handoff, MikroTik, customer access paths, and trusted NetBill management link](./NETWORK-CONNECTION-DIAGRAM.svg)

> **Important:** NetBill does not provide an internet connection or create the upstream ISP account. You need an active internet service and permission to resell or distribute it to customers. The upstream provider supplies the WAN connection settings.
>
> The examples assume a fresh router with `ether1` as WAN, a client-facing bridge called `bridge-clients`, and a sample management address of `192.168.88.10`. They are examples, not a ready-to-paste configuration for a live router. Existing router configurations, firewalls, VLANs, and optical equipment differ. Save a backup and have local/console recovery access before changing a production router.

## 1. Plan the connection

Write down these details before configuring anything:

| Detail | Example / where to find it |
| --- | --- |
| Upstream internet device | ISP ONT/modem, existing ISP router, or upstream Ethernet handoff |
| WAN handoff type | DHCP, static IP, or upstream PPPoE credentials |
| MikroTik WAN port | Usually `ether1`; confirm the label and current config |
| Subscriber handoff | Direct Ethernet, access switch, or an OLT/ONU carrying the PPPoE service |
| Customer-side ports | Ports reserved for the client network; do not include the WAN port |
| NetBill PC/server LAN IP | Give the PC/server a stable address reachable from the router, for example `192.168.88.10` |
| PPPoE plan profiles | Plan name and upload/download rates agreed for each service plan |

The basic path is:

```text
Internet provider
       |
ISP ONT/modem
       | Ethernet WAN handoff
MikroTik ether1 (WAN)
       | RouterOS routing + PPPoE server
bridge-clients (customer-side bridge)
       |
Access switch / transparent OLT and ONT
       |
Customer router WAN port (PPPoE client)

NetBill PC/server ---- trusted LAN/management network ---- MikroTik
```

Do not bridge the WAN port into the customer LAN. Keep management access separate from customer access where possible.

## 2. Back up the router and protect your access

1. Use WinBox from a computer physically connected to the router's trusted management LAN.
2. Enter **Safe Mode** before making changes (`Ctrl+X` in the RouterOS terminal; confirm that Safe Mode is enabled). If your management session disconnects, Safe Mode can roll back unsaved changes.
3. Save both a binary backup and a text export in WinBox. Keep them somewhere other than the router.
4. Record the current management IP, WAN interface, LAN bridge, DHCP configuration, routes, firewall rules, and VLANs.
5. Make one change at a time and verify connectivity before continuing. Do not factory-reset or paste a complete firewall/configuration example into a working router.

## 3. Connect and configure the upstream WAN

Connect the ISP modem/ONT Ethernet handoff to the MikroTik WAN port, commonly `ether1`. Configure **one** of the following WAN methods, as supplied by your internet provider.

### Option A: ISP handoff by DHCP

If the ISP device assigns an address automatically, the MikroTik WAN interface is an Ethernet WAN, and the device is not expecting a PPPoE login, use a DHCP client:

```routeros
/ip dhcp-client add interface=ether1 add-default-route=yes use-peer-dns=yes disabled=no
```

In WinBox, go to **IP → DHCP Client** and confirm that the client on the WAN interface reaches **bound** and receives an address and default route.

### Option B: ISP handoff by static IP

Use the exact address, prefix, gateway, and DNS values issued by the provider. Replace the example values; do not use them as real provider settings:

```routeros
/ip address add address=<ISP-IP>/<PREFIX> interface=ether1
/ip route add dst-address=0.0.0.0/0 gateway=<ISP-GATEWAY>
/ip dns set servers=<ISP-DNS-1>,<ISP-DNS-2> allow-remote-requests=no
```

Do not add a second default route if the router already has one. Ask the provider to confirm whether the address is assigned to your WAN Ethernet interface or to an upstream device.

### Option C: ISP handoff by PPPoE

If the provider supplies a PPPoE username and password and the ISP ONT is in bridge/transparent mode, create the **upstream PPPoE client** on the WAN Ethernet. Replace the placeholders with the provider's credentials:

```routeros
/interface pppoe-client add name=pppoe-wan interface=ether1 user="<UPSTREAM-USERNAME>" password="<UPSTREAM-PASSWORD>" add-default-route=yes use-peer-dns=yes disabled=no
```

The PPPoE WAN client is the internet connection from your provider. It is separate from the PPPoE server/accounts that your customers use.

If the ISP modem/ONT is in router mode and already provides internet over DHCP, select Option A instead. That arrangement may introduce double NAT. Ask the provider before changing an ONT to bridge mode; bridging can disconnect their TV, voice, or management services.

**WAN check:** in WinBox, confirm the WAN has the expected connected address/PPPoE status and the active default route. From the MikroTik terminal run:

```routeros
/ping 1.1.1.1 count=4
/ping example.com count=4
```

The first checks IP reachability; the second also checks name resolution. If these fail, fix the upstream connection before setting up customer PPPoE.

## 4. Set up the customer-side LAN bridge

For a new router only, select the ports dedicated to customer traffic and put those ports into one customer bridge. Never add the WAN interface or a management-only interface to this bridge. Example ports below are placeholders:

```routeros
/interface bridge add name=bridge-clients
/interface bridge port add bridge=bridge-clients interface=ether2
/interface bridge port add bridge=bridge-clients interface=ether3
/ip address add address=192.168.88.1/24 interface=bridge-clients
```

If the bridge or ports already exist, use the existing interface instead of creating duplicates. If your OLT carries subscriber traffic in a VLAN, configure the matching VLAN end-to-end using your OLT and MikroTik design. A VLAN mismatch prevents PPPoE discovery.

Give the NetBill PC/server a stable address on the trusted management network. Do not expose the router's management address or REST API on its WAN interface.

## 5. Provide routing and NAT to customer sessions

Add the actual WAN interface to your existing RouterOS WAN interface list. For DHCP or static Ethernet, the WAN is typically `ether1`; for an upstream PPPoE client, it is typically `pppoe-wan`. Check **Interfaces → Interface List** first to avoid duplicate or conflicting entries.

```routeros
/interface list member add list=WAN interface=<WAN-INTERFACE>
/ip firewall nat add chain=srcnat out-interface-list=WAN action=masquerade comment="PPPoE customer internet"
```

Use your existing, reviewed firewall policy. It must permit authenticated PPPoE client traffic to forward out to the WAN, allow established/related return traffic, and block unsolicited management access from the internet. RouterOS default firewall rules can be tailored to interface lists; verify that dynamically created PPPoE interfaces are included in the trusted/forwarding policy. Do not add a broad WAN-to-router accept rule.

For an existing router, ask the administrator to review firewall rule order, interface lists, fast-track rules, address lists, and any current NAT before making changes.

## 6. Create a PPPoE server for customers

Create an address pool for customer PPP sessions, a default PPP profile, and a PPPoE server on the **client-side bridge**. The sample addresses must not overlap your WAN, management, LAN, or other routed networks.

```routeros
/ip pool add name=pool-pppoe ranges=10.20.0.10-10.20.0.254
/ppp profile add name=pppoe-default local-address=10.20.0.1 remote-address=pool-pppoe dns-server=1.1.1.1,8.8.8.8 only-one=yes
/interface pppoe-server server add name=pppoe-customers interface=bridge-clients service-name=netbill default-profile=pppoe-default one-session-per-host=yes disabled=no
```

If your LAN interface list is part of the forward firewall, configure the PPP profile's `interface-list` to add dynamic PPPoE interfaces to the appropriate trusted client list. Use the list name already present in your router. Verify the final firewall behavior with a test customer; a PPPoE session can connect successfully and still lack internet access if forwarding or NAT is wrong.

PPPoE adds overhead to standard Ethernet. RouterOS documents an Ethernet-based PPPoE MTU/MRU maximum of **1492 bytes**. Use automatic/default negotiation unless your access network requires a specific MTU. Investigate path-MTU/MSS only if websites or large downloads fail despite a working PPPoE login.

## 7. Create service profiles and customer credentials

Create a RouterOS PPP profile for each speed plan. Example profile only (check the upload/download order against your router/version and verify actual throughput):

```routeros
/ppp profile add name=pppoe-100m local-address=10.20.0.1 remote-address=pool-pppoe dns-server=1.1.1.1,8.8.8.8 only-one=yes rate-limit=20M/100M
```

Then create a PPPoE secret for each customer:

```routeros
/ppp secret add name="<CUSTOMER-PPPOE-USERNAME>" password="<CUSTOMER-PPPOE-PASSWORD>" service=pppoe profile=pppoe-100m
```

In the NetBill admin site:

1. Create a service plan with its upload limit, download limit, and monthly price.
2. Add the subscriber using **exactly the same PPPoE username** as the RouterOS secret.
3. Enter the same PPPoE password in NetBill and on the router. NetBill encrypts its stored copy; it does not create or change router secrets.
4. When the MikroTik REST API is configured, NetBill creates or updates a dedicated RouterOS PPP profile for the selected plan, assigns it to the matching PPPoE secret, and disconnects the current session so the limits take effect on reconnect. The profile uses a `netbill-plan-<plan-id>` name and the RouterOS `rate-limit` format `upload/download` in Mbps. You can also change an existing subscriber's plan from the Subscribers page; NetBill applies the new profile before saving the plan change.
5. If the REST API is not configured, the subscriber can still be created, but the speed must be assigned manually in RouterOS. If API provisioning fails, NetBill reports the error and does not create the subscriber portal account.
6. Create and test a portal login separately.
7. Record the ONT/PON port and subscriber map coordinates if needed.

Customer equipment must initiate a PPPoE connection on its WAN interface with the subscriber's PPPoE username/password. Put an ONT in bridge mode (or use a correctly configured transparent VLAN/service) when its routing mode would otherwise intercept PPPoE.

Check the MikroTik **PPP → Active Connections** list. A test customer should receive an address in the pool and be able to reach the internet. Disconnect the test session, confirm it can reconnect, then use NetBill's Suspend/Reconnect controls on a test account before onboarding customers.

## 8. Connect NetBill securely to the router

The running app in this workspace currently binds to `127.0.0.1:8000`; that is a development web server. NetBill makes outbound requests from the PHP server to MikroTik's REST API, so the **Windows/XAMPP host itself** must be able to reach the router's trusted management IP. Remote staff also need a properly secured production deployment rather than the local development server.

1. Give the NetBill PC/server a stable LAN IP and make sure it can reach the MikroTik management address.
2. In WinBox, use an existing trusted certificate to enable **IP → Services → www-ssl**. Restrict the service's allowed source addresses to the NetBill server (for example `192.168.88.10/32`) and other explicitly trusted admin hosts only.
3. Create a dedicated RouterOS user/group for NetBill, not the `admin` account. Grant only the read/write/REST API permissions required to read PPP secrets, change `disabled` on PPP secrets, disconnect PPP active sessions, and read a non-sensitive configuration export. RouterOS privilege requirements vary by version; verify the access by testing against a test subscriber. Do not expose `www-ssl`/REST API on the public WAN.
4. Configure the following keys in the project `.env` file. Use the **trusted LAN management address**, not the router's public address:

   ```dotenv
   MIKROTIK_URL=https://192.168.88.1
   MIKROTIK_USERNAME=netbill-api
   MIKROTIK_PASSWORD=<A-UNIQUE-ROUTER-API-PASSWORD>
   MIKROTIK_VERIFY_TLS=true
   ```

5. Make sure the Windows PHP installation trusts the router's HTTPS certificate. Do not disable TLS verification for a production router.
6. From the project directory, run `php artisan config:clear` after changing `.env`.
7. Open **Admin → Subscribers**, add a test subscriber whose matching PPP secret already exists on the router, then suspend and reconnect that subscriber. Review the router's PPP secret and active-session lists after each action.

The billing app automatically suspends an account only after an invoice is overdue beyond the configured grace period, and it re-enables the account after outstanding overdue invoices are paid. It only works while the Laravel scheduler is running.

## 9. Run NetBill on the trusted local network

Do not expose `artisan serve` directly to the public internet. For a quick trusted-LAN demonstration only, start the development server listening on your LAN and allow port 8000 only from your private network in Windows Firewall:

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

Other devices can open `http://<NETBILL-PC-LAN-IP>:8000`. This is not a production deployment: use Apache/Nginx with HTTPS, a proper production web server, backups, and an update process before allowing external access. For online PayMongo webhooks, the deployed application also needs a stable, publicly reachable **HTTPS** URL; never forward the MikroTik management/API port to the internet.

On the NetBill PC, run the billing scheduler in a separate terminal:

```powershell
php artisan schedule:work
```

Set SMTP settings in `.env`; test mail delivery before relying on email reminders. Online payments use PayMongo; configure its signed HTTPS webhook as described in [README.md](./README.md). Semaphore SMS and Telegram are optional.

## 10. Troubleshooting

| Symptom | Checks |
| --- | --- |
| MikroTik cannot ping an internet IP | WAN type, upstream service status, provider PPPoE credentials, DHCP lease/static address, active default route, and upstream modem mode |
| MikroTik can ping IPs but not domain names | DNS servers and DNS resolution configuration |
| Customer cannot discover/connect to PPPoE server | Customer WAN PPPoE setting, OLT/ONT bridge or VLAN transport, correct customer-facing bridge, and PPPoE server enabled on that interface |
| PPPoE authenticates but customer has no internet | PPP profile IP pool, NAT WAN interface list, IP forwarding/firewall rule order, DNS, and overlapping IP subnets |
| Customer gets an IP but traffic stalls on large sites/downloads | Check PPPoE MTU/MRU and path-MTU/MSS behavior along the access and upstream links |
| NetBill suspend/reconnect reports router authentication, connection, or permission errors | Verify PC-to-router management reachability, trusted HTTPS certificate, `www-ssl` source restriction, API username/group policy, and exact RouterOS PPPoE secret name |
| Reconnecting a paid customer fails | Check whether another overdue invoice remains; inspect the Laravel error/logs and retry after router connectivity is restored |
| Remote browser cannot open the development site | `artisan serve` is bound only to `127.0.0.1`; use a trusted-LAN-only development bind for a demo or deploy behind HTTPS for production |

## Further reading

- [MikroTik RouterOS PPPoE](https://help.mikrotik.com/docs/spaces/ROS/pages/2031625/PPPoE)
- [MikroTik RouterOS REST API](https://help.mikrotik.com/docs/spaces/ROS/pages/47579162/REST+API)
- [MikroTik RouterOS user groups and permissions](https://help.mikrotik.com/docs/spaces/ROS/pages/8978504/User)
- [MikroTik IP services](https://help.mikrotik.com/docs/spaces/ROS/pages/103841820/Services)
