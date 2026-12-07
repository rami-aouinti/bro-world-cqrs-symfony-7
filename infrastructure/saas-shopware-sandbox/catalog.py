"""Deterministic, fictional merchandising fixtures; no external dependencies."""
from html import escape
import re

CATEGORIES = (
    ("electronics","Wireless Headphones","Northbyte",6990,"#2563eb"),
    ("home","Desk Lamp","Luma Studio",3990,"#d97706"),
    ("sports","Training Backpack","Summit Lab",5490,"#059669"),
    ("fashion","Cotton T-Shirt","Urban Thread",1990,"#9333ea"),
    ("office","Mechanical Keyboard","Northbyte",8990,"#475569"),
    ("kitchen","Insulated Bottle","Luma Studio",2490,"#0891b2"),
    ("travel","Travel Organizer","Summit Lab",2990,"#be185d"),
    ("accessories","Canvas Tote","Urban Thread",1590,"#7c3aed"),
)
COLORS=("Black","White","Blue","Green","Sand")

def metadata(number):
    if not 1<=number<=250:
        raise ValueError("Invalid fixture number")
    category, title, brand, base, accent=CATEGORIES[(number-1)%len(CATEGORIES)]
    color=COLORS[((number-1)//len(CATEGORIES))%len(COLORS)]
    cents=base+((number-1)//40)*500
    return dict(name=f"{title} {color} — {number:03}",category=category,
                brand=brand,description=f"Fictional {title.lower()} in {color.lower()} for sandbox demonstrations.",
                priceCents=cents,currency="EUR",attributes={"color":color,"collection":"Demo 2026"},accent=accent)

def product(row):
    number=int(row["sku"].rsplit("-",1)[1])
    data=metadata(number)
    data.pop("accent")
    cents=data.pop("priceCents")
    return {**data,"id":row["id"],"productNumber":row["sku"],"stock":row["stock"],"active":True,
            "price":[{"currencyId":"b7d2554b0ce847cd82f3ac9bd1c0dfca","gross":cents/100,"net":round(cents/119,2),"linked":True}],
            "priceCents":cents,"cover":{"media":{"url":"/sandbox/media/"+row["id"]+".svg"}}}

def image(row):
    number=int(row["sku"].rsplit("-",1)[1])
    data=metadata(number)
    name=escape(data["name"])
    category=escape(data["category"].upper())
    sku=escape(row["sku"])
    return f"""<svg xmlns="http://www.w3.org/2000/svg" width="640" height="480" viewBox="0 0 640 480">
<rect width="640" height="480" fill="#f1f5f9"/>
<rect x="44" y="44" width="552" height="392" rx="28" fill="white"/>
<rect x="70" y="70" width="500" height="260" rx="20" fill="{data['accent']}"/>
<circle cx="320" cy="180" r="80" fill="white" opacity=".18"/>
<rect x="264" y="124" width="112" height="112" rx="20" fill="white" opacity=".85"/>
<text x="320" y="192" font-size="32" font-family="sans-serif" text-anchor="middle" fill="{data['accent']}">{number:03}</text>
<text x="320" y="291" font-size="22" font-family="sans-serif" text-anchor="middle" fill="white">{category}</text>
<text x="320" y="374" font-size="20" font-family="sans-serif" text-anchor="middle" fill="#0f172a">{name}</text>
<text x="320" y="408" font-size="14" font-family="sans-serif" text-anchor="middle" fill="#64748b">{sku} · SYNTHETIC DEMO</text>
</svg>""".encode()
