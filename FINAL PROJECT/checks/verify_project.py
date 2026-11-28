"""Verify delivered assets, official menu data, and SQL constraints locally.

The SQL smoke check uses SQLite after translating MySQL-only declaration
syntax. It does not replace the PHP/MySQL integration suite.
"""
from pathlib import Path
from urllib.parse import urlparse, unquote
import json
import re
import sqlite3
from lxml import html

ROOT = Path(__file__).resolve().parents[1]
catalog = json.loads((ROOT / 'app/Data/menu.json').read_text())
assert len(catalog['items']) == 71
expected = {
    ('Cafe Mocha', '12 oz hot / iced'): '130.00',
    ('Cafe Mocha', '16 oz iced'): '150.00',
    ('Matcha Latte', 'Hot'): '120.00',
    ('Matcha Latte', 'Iced'): '145.00',
    ('Americano', 'Hot'): '80.00',
    ('Plain', 'Classic'): '85.00',
    ('Banatella', 'Premium'): '135.00',
}
by_key = {(p['name'], p['variant']): p for p in catalog['items']}
for key, price in expected.items():
    assert by_key[key]['price'] == price, (key, price)
assert len(by_key) == 71
print('PASS 71 official menu variants, unique names/variants, and representative printed prices')

for filename in ['PREVIEW.html', 'MENU_PREVIEW.html']:
    text = (ROOT / filename).read_text()
    assert '<?' not in text
    doc = html.fromstring(text)
    ids = doc.xpath('//@id')
    assert len(ids) == len(set(ids))
    assert len(doc.xpath('//h1')) == 1
    assert not doc.xpath('//img[not(@alt)]')
    for attribute in ['src', 'href']:
        for target in doc.xpath('//@' + attribute):
            parsed = urlparse(target)
            if parsed.scheme or not parsed.path:
                continue
            assert (ROOT / unquote(parsed.path)).is_file(), (filename, target)
    print('PASS', filename, 'has one h1, unique IDs, image alt attributes, and valid local assets')

db = sqlite3.connect(':memory:')
db.execute('PRAGMA foreign_keys=ON')
schema = (ROOT / 'database/schema.sql').read_text()
for statement in re.findall(r'CREATE TABLE .*?ENGINE=InnoDB;', schema, re.S):
    statement = statement.replace('INT UNSIGNED AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT').replace('INT UNSIGNED', 'INT')
    statement = re.sub(r'^\s*INDEX [^\n]+\n', '', statement, flags=re.M).replace(' ENGINE=InnoDB', '')
    db.execute(statement)
seed = (ROOT / 'database/menu_seed.sql').read_text()
seed = re.sub(r'^USE .*?;\s*', '', seed, flags=re.M)
db.executescript(seed)
assert db.execute('SELECT COUNT(*) FROM products').fetchone()[0] == 71
assert db.execute('SELECT SUM(stock_quantity) FROM products').fetchone()[0] == 0
keys = db.execute('PRAGMA foreign_key_list(sales)').fetchall()
assert {row[3]: row[2] for row in keys} == {'product_id':'products','customer_id':'customers','sold_by':'users'}
try:
    db.execute('UPDATE products SET stock_quantity=-1 WHERE id=1')
    raise AssertionError('Negative stock was accepted')
except sqlite3.IntegrityError:
    db.rollback()
db.execute("INSERT INTO users (username,full_name,password,created_at) VALUES ('fixture','Fixture','not-a-real-account','2026-11-28 00:00:00')")
db.execute("INSERT INTO customers (full_name,email,created_at) VALUES ('Fixture','fixture@example.com','2026-11-28 00:00:00')")
db.execute("INSERT INTO sales (product_id,customer_id,sold_by,quantity,total_price,created_at,unit_price,product_name,variant,customer_name,staff_name,request_key) VALUES (1,1,1,1,140,'2026-11-28 00:00:00',140,'Fixture','12 oz','Fixture','Fixture','abc')")
db.execute('DELETE FROM customers WHERE id=1')
assert db.execute('SELECT customer_id,customer_name FROM sales').fetchone() == (None,'Fixture')
try:
    db.execute('DELETE FROM products WHERE id=1')
    raise AssertionError('Referenced product deletion was accepted')
except sqlite3.IntegrityError:
    pass
print('PASS SQL structure/seed, three foreign keys, zero initial stock, negative-stock rejection, customer SET NULL, and referenced-product protection (SQLite smoke check)')

for path in (ROOT / 'app/Views/pos').glob('*.php'):
    text = path.read_text()
    for form in re.findall(r'<form\b.*?</form>', text, re.S):
        if re.search(r'method="post"', form):
            assert 'csrf_field()' in form, path
ignore_rules = (ROOT / '.gitignore').read_text().splitlines()
assert '.env' in ignore_rules, 'Local .env credentials must be ignored by Git.'
assert (ROOT / '.env.example').is_file(), 'A safe environment template must be included.'
assert json.loads((ROOT / 'app/Data/reviews.json').read_text()) == [], 'Reviews must not be fabricated.'
print('PASS all POS POST forms include CSRF fields; local credentials are ignored; no reviews are invented')
