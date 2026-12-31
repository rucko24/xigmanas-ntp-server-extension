#!/bin/sh
#
# Starts the ntpd of the extension on a plain FreeBSD, with the configxml.subr of XigmaNAS and a
# configuration of its own. For a throwaway machine (CI, a jail), as root. It refuses to run
# where there is a XigmaNAS. Usage: XIGMANAS_SRC=/path/to/sources sh tests/freebsd.sh
#
set -eu

ext=$( cd "$( dirname "$0" )/.." && pwd )
core=${XIGMANAS_SRC:?XIGMANAS_SRC has to point to the sources of XigmaNAS}
conf=/var/etc/ntp.conf

fail() { echo "FAILED: $1"; [ -f ${conf} ] && cat ${conf}; exit 1; }

if [ -e /etc/prd.name ] || [ -e /conf/config.xml ]; then
	echo "This is a XigmaNAS or has its files, nothing is touched."
	exit 1
fi
[ -x /usr/local/bin/xml ] || env ASSUME_ALWAYS_YES=yes pkg install -q xmlstarlet

cleanup()
{
	sh "${ext}/ntpserver-rc" onestop > /dev/null 2>&1 || true
	rm -f /etc/prd.name /etc/configxml.subr /conf/config.xml ${conf}
}
trap cleanup EXIT

echo xigmanas > /etc/prd.name
cp "${core}/etc/configxml.subr" /etc/configxml.subr
mkdir -p /conf
# 192.0.2.1 is an address for documentation: no network is needed
cat > /conf/config.xml <<'XML'
<?xml version="1.0"?>
<xigmanas>
	<system><ntp><enable/><timeservers>192.0.2.1</timeservers></ntp></system>
	<ntpd>
		<localclock/>
		<allow>192.168.1.0/24 2001:db8::/32</allow>
		<auxparam>leapfile /var/db/ntpd.leap-seconds.list</auxparam>
	</ntpd>
</xigmanas>
XML
service ntpd onestop > /dev/null 2>&1 || true

sh "${ext}/ntpserver-rc" onestart || fail "ntpd does not start"
sleep 3
sh "${ext}/ntpserver-rc" onestatus || fail "ntpd is not running"
for line in "server 192.0.2.1 iburst" "tos orphan 10" "restrict default ignore" \
	"restrict 192.168.1.0 mask 255.255.255.0 nomodify notrap nopeer noquery" \
	"restrict 2001:db8:: mask ffff:ffff:0:0:0:0:0:0 nomodify notrap nopeer noquery" \
	"leapfile /var/db/ntpd.leap-seconds.list"; do
	grep -qxF "${line}" ${conf} || fail "the configuration lacks: ${line}"
done
# ntpd has read the file: it knows the server of it
ntpq -pn 127.0.0.1 | grep -F 192.0.2.1 || fail "ntpd does not list the server of the configuration"
sh "${ext}/ntpserver-rc" onestop || fail "ntpd does not stop"

# the time servers of the extension replace those of System > General
sed -i '' 's|<ntpd>|<ntpd><timeservers>192.0.2.9</timeservers>|' /conf/config.xml
sh "${ext}/ntpserver-rc" onestart || fail "ntpd does not start with its own time servers"
grep -qxF "server 192.0.2.9 iburst" ${conf} || fail "its own time server is not used"
if grep -q "192.0.2.1 " ${conf}; then fail "the server of System > General is still used"; fi
sh "${ext}/ntpserver-rc" onestop || fail "ntpd does not stop again"
if sh "${ext}/ntpserver-rc" onestatus > /dev/null; then fail "ntpd is still running"; fi
echo OK
