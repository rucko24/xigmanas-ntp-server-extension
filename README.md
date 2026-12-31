# NTP Server for XigmaNAS

Extension which lets other hosts take their time from the NAS (feature request #53). The time
servers are those of System > General.

## Install

Copy this folder to a dataset, for example `/mnt/pool1/extensions/ntpserver`, and run as root:

```sh
sh /mnt/pool1/extensions/ntpserver/ntpserver-init install
```

Then open **Extensions > NTP Server**, press **Enable**. The tab **Information** shows the time
sources. After changing the time servers in System > General press **Restart**.

## Remove

```sh
sh /mnt/pool1/extensions/ntpserver/ntpserver-init remove
```
