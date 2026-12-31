[![release](https://img.shields.io/github/v/release/rucko24/xigmanas-ntp-server-extension)](https://github.com/rucko24/xigmanas-ntp-server-extension/releases/latest)
[![ci](https://github.com/rucko24/xigmanas-ntp-server-extension/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/rucko24/xigmanas-ntp-server-extension/actions/workflows/ci.yml)

---

# NTP Server for XigmaNAS

Extension which lets other hosts take their time from the NAS (feature request #53). The time
servers are those of System > General.

## Install

Run as root, replacing `MYPOOL` with the name of your pool:

```sh
df /mnt/MYPOOL | grep -q ' /mnt/MYPOOL$' && mkdir -p /mnt/MYPOOL/extensions/ntpserver && cd /mnt/MYPOOL/extensions/ntpserver && fetch -qo - https://github.com/rucko24/xigmanas-ntp-server-extension/archive/refs/heads/main.tar.gz | tar -xzf - --strip-components 1 && ./ntpserver-init install || echo "Not installed: check that /mnt/MYPOOL is a pool, and the errors above."
```

Then open **Extensions > NTP Server**, press **Enable**. The tab **Information** shows the time
sources. After changing the time servers in System > General press **Restart**.

## Tests

```sh
cd tests && composer install && ./vendor/bin/pest --test-directory=. -c phpunit.xml
```

The test of the form field needs the sources of XigmaNAS: `XIGMANAS_SRC=/path/to/xigmanas`.

## Update

The tab **Maintenance** tells if there is a newer release and installs it with **Update**.

## Remove

Use **Uninstall** in the tab **Maintenance**, or:

```sh
sh /mnt/MYPOOL/extensions/ntpserver/ntpserver-init remove
```
