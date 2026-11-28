"""Build offline public-page previews from the actual PHP view and official menu.

This is deliberately a restricted view exporter, not a PHP interpreter or a POS
replacement. It rejects unexpected template expressions instead of hiding them.
"""
from pathlib import Path
import html
import json
import re

ROOT = Path(__file__).resolve().parents[1]
CATALOG = json.loads((ROOT / 'app/Data/menu.json').read_text())
CONFIG = (ROOT / 'app/Config/Cafe.php').read_text()
CAFE = dict(re.findall(r"public string \$(\w+) = '([^']*)';", CONFIG))
HELPER = (ROOT / 'app/Helpers/cafe_helper.php').read_text()
ICONS = dict(re.findall(r"'([a-z]+)' => '([^']*)'", HELPER))


def icon(name):
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ICONS[name] + '</svg>'


def export(full=False):
    text = (ROOT / 'app/Views/site/home.php').read_text()
    # Resolve the only nested optional blocks first.
    text = re.sub(r'<\?php if \(\$cafe->hours\): \?>.*?<\?php endif \?>', '', text, flags=re.S)
    text = re.sub(r'<\?php if \(\$reviews\): \?>.*?<\?php endif \?>', '', text, flags=re.S)
    custom_pattern = r'<\?php foreach \(\$catalog\[\'customs\'\] as \$custom\): \?>(.*?)<\?php endforeach \?>'
    def customs(match):
        return ''.join(match.group(1).replace("<?= esc($custom['name']) ?>", html.escape(row['name'])).replace("<?= peso($custom['price']) ?>", '₱' + str(row['price'])) for row in CATALOG['customs'])
    text = re.sub(custom_pattern, customs, text, flags=re.S)
    category_pattern = r'<\?php foreach \(\$catalog\[\'categories\'\] as \$index => \$category\): \?>(.*?)<\?php endforeach \?>'
    def categories(match):
        return ''.join(match.group(1).replace('<?= esc($category) ?>', html.escape(category)).replace("<?= $index === 0 ? 'true' : 'false' ?>", str(i == 0).lower()) for i, category in enumerate(CATALOG['categories']))
    text = re.sub(category_pattern, categories, text, flags=re.S)
    # No remaining conditional is nested after these two passes.
    for condition, value in [('!$menuOnly', not full), ('$menuOnly', full)]:
        pattern = r'<\?php if \(' + re.escape(condition) + r'\): \?>(.*?)<\?php endif \?>'
        text = re.sub(pattern, lambda m: m.group(1) if value else '', text, flags=re.S)
    def ternary(match):
        return match.group(1) if full else match.group(2)
    text = re.sub(r"<\?= \$menuOnly \? '([^']*)' : '([^']*)' \?>", ternary, text)
    text = text.replace('<?= json_encode($catalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>', json.dumps(CATALOG, ensure_ascii=False).replace('<', '\\u003c'))
    text = re.sub(r"<\?= base_url\('([^']*)'\) \?>", lambda m: 'public/' + m.group(1), text)
    def site(match):
        route = match.group(1) or ''
        if route == 'menu': return 'MENU_PREVIEW.html'
        if route == 'login': return 'http://localhost:8080/login'
        if route.startswith('/#'): return 'PREVIEW.html' + route[1:]
        if not route: return 'PREVIEW.html'
        raise ValueError('Unexpected preview route: ' + route)
    text = re.sub(r"<\?= site_url\((?:'([^']*)')?\) \?>", site, text)
    text = re.sub(r'<\?= esc\(\$cafe->(\w+)\) \?>', lambda m: html.escape(CAFE[m.group(1)], quote=True), text)
    text = re.sub(r"<\?= icon\('([a-z]+)'\) \?>", lambda m: icon(m.group(1)), text)
    leftovers = re.findall(r'<\?.*?\?>', text, re.S)
    if leftovers: raise ValueError('Unresolved view expressions: ' + repr(leftovers))
    name = 'MENU_PREVIEW.html' if full else 'PREVIEW.html'
    (ROOT / name).write_text(text)
    print('Exported', name)


if __name__ == '__main__':
    export(False)
    export(True)
