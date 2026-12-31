#!/usr/bin/env python3
"""Write ntpserver.mo next to each ntpserver.po, like msgfmt. Run it after changing a .po file."""
import ast
import pathlib
import struct


def read(po):
    texts, key, value = {}, None, None
    for line in po.read_text(encoding='utf-8').splitlines() + ['msgid ""']:
        if line.startswith('msgid '):
            if key is not None:
                texts[key] = value
            key, value = ast.literal_eval(line[6:]), ''
        elif line.startswith('msgstr '):
            value = ast.literal_eval(line[7:])
    return texts


def write(texts, mo):
    keys = sorted(texts)
    count = len(keys)
    position = 28 + 16 * count
    tables = [b'', b'']
    data = b''
    for table, items in enumerate((keys, [texts[k] for k in keys])):
        for item in items:
            item = item.encode()
            tables[table] += struct.pack('<II', len(item), position + len(data))
            data += item + b'\0'
    header = struct.pack('<7I', 0x950412de, 0, count, 28, 28 + 8 * count, 0, 0)
    mo.write_bytes(header + tables[0] + tables[1] + data)


for po in pathlib.Path(__file__).parent.parent.glob('gui/ext/ntpserver/locale/*/LC_MESSAGES/ntpserver.po'):
    write(read(po), po.with_suffix('.mo'))
