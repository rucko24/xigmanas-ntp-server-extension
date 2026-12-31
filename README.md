[![release](https://img.shields.io/github/v/release/rucko24/xigmanas-ntp-server-extension)](https://github.com/rucko24/xigmanas-ntp-server-extension/releases/latest)
[![ci](https://github.com/rucko24/xigmanas-ntp-server-extension/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/rucko24/xigmanas-ntp-server-extension/actions/workflows/ci.yml)

---

# NTP Server for XigmaNAS

Extension which lets other hosts take their time from the NAS (feature request #53). Its time
servers are its own, or those of System > General while the field is empty. With its own servers, NTP
in System > General can stay disabled, and with it the scheduled ntpdate job.

## Install

Run as root, replacing `MYPOOL` with the name of your pool:

```sh
df /mnt/MYPOOL | grep -q ' /mnt/MYPOOL$' && mkdir -p /mnt/MYPOOL/extensions/ntpserver && cd /mnt/MYPOOL/extensions/ntpserver && fetch -qo - https://github.com/rucko24/xigmanas-ntp-server-extension/archive/refs/heads/main.tar.gz | tar -xzf - --strip-components 1 && ./ntpserver-init install || echo "Not installed: check that /mnt/MYPOOL is a pool, and the errors above."
```

Then open **Extensions > NTP Server**, press **Enable**. The tab **Information** shows the time
sources. The time servers are set with **Edit**, in **Time Servers**. After
changing those of System > General instead press **Restart**. The tab **Log** follows `clog_logdir`
when the logs were moved.

## Languages

The page is in English, Spanish and French, after the language of the WebGUI. The texts are in
`gui/ext/ntpserver/locale`: after changing a `.po` file run `python3 tests/compile.py`.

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
