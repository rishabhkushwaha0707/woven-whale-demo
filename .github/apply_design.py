"""Puts a design code from the Woven Whale style strip into index.html.
Example code: WW indigo cormorant raised white auto photo 558,100,1 tile -,-,-,-
Anything that does not match the allowed values exactly is refused."""
import os, re, sys

STYLES = "loom rust ink moss royal bronze navy green terracotta peacock olive wine cocoa indigo gold".split()
FONTS = {
    "outfit": "Outfit:wght@300;400;500;600", "plain": "Outfit:wght@300;400;500;600",
    "cormorant": "Cormorant+Garamond:wght@400;500;600", "bodoni": "Bodoni+Moda:wght@400;500",
    "playfair": "Playfair+Display:wght@400;500", "garamond": "EB+Garamond:wght@400;500",
    "gilda": "Gilda+Display", "prata": "Prata", "marcellus": "Marcellus", "italiana": "Italiana",
    "tenor": "Tenor+Sans", "jost": "Jost:wght@400",
}
TILES = "studio soft rich float line bold double stitch weave grad raised inset sharp open".split()
TILE_COLOURS = "snow stone parch leaf white ivory cream sand blush rose sage mint mist lilac pearl match two".split()
PHOTOS = "auto tall wide".split()
CODE = re.compile(r"WW ([a-z]+) ([a-z]+) ([a-z]+) ([a-z]+) ([a-z]+) photo (\d{1,3}),(\d{1,3}),(\d{1,2}) tile (-|\d{1,2}),(-|\d{1,2}),(-|\d{1,2}),(-|\d{1,2})")


def parse(text):
    m = CODE.fullmatch(" ".join(text.split()))
    if not m:
        raise ValueError("the design code is not complete")
    style, font, tile, colour, photo = m.groups()[:5]
    for value, allowed in ((style, STYLES), (font, FONTS), (tile, TILES), (colour, TILE_COLOURS), (photo, PHOTOS)):
        if value not in allowed:
            raise ValueError("unknown option: " + value)
    h, w, c = map(int, m.groups()[5:8])
    if not ((h == 0 or 200 <= h <= 760) and 60 <= w <= 100 and c <= 48):
        raise ValueError("the photo size is out of range")
    tl = []
    for value, top in zip(m.groups()[8:], (32, 24, 20, 10)):
        if value != "-" and int(value) > top:
            raise ValueError("a tile slider is out of range")
        tl.append("null" if value == "-" else str(int(value)))
    return style, font, tile, colour, photo, h, w, c, tl


def apply(html, code):
    style, font, tile, colour, photo, h, w, c, tl = parse(code)

    def put(pattern, new):
        nonlocal html
        html, n = re.subn(pattern, lambda _: new, html)
        if n != 1:
            raise ValueError("the page has changed, so the design could not be placed")

    put(r"pick=\{style:'[a-z]+',font:'[a-z]+',fin:'[a-z]+',tc:'[a-z]+',ph:'[a-z]+'\}",
        f"pick={{style:'{style}',font:'{font}',fin:'{tile}',tc:'{colour}',ph:'{photo}'}}")
    put(r"const shape=\{h:\d+,w:\d+,c:\d+\}", f"const shape={{h:{h},w:{w},c:{c}}}")
    put(r"const TL=\{r:\w+,g:\w+,w:\w+,s:\w+\}", "const TL={r:%s,g:%s,w:%s,s:%s}" % tuple(tl))
    if 'id="hf"' in html:
        put(r'<link id="hf"[^>]*>', '<link id="hf" rel="stylesheet" href="https://fonts.googleapis.com/css2?family=%s&family=Figtree:wght@400;500;600&display=swap">' % FONTS[font])
        put(r'<link rel="icon"[^>]*>', f'<link rel="icon" href="img/w_{style}.png">')
    return html


def read(html):
    p = re.search(r"pick=\{style:'(\w+)',font:'(\w+)',fin:'(\w+)',tc:'(\w+)',ph:'(\w+)'\}", html).groups()
    s = re.search(r"const shape=\{h:(\d+),w:(\d+),c:(\d+)\}", html).groups()
    t = re.search(r"const TL=\{r:(\w+),g:(\w+),w:(\w+),s:(\w+)\}", html).groups()
    return "WW " + " ".join(p) + " photo " + ",".join(s) + " tile " + ",".join("-" if v == "null" else v for v in t)


if __name__ == "__main__":
    old = open("index.html", encoding="utf-8").read()
    try:
        lines = os.environ.get("DESIGN", "").strip().splitlines()
        new = apply(old, lines[0] if lines else "")  # only the first line is the code
    except ValueError as e:
        print("refused:", e)
        sys.exit(1)
    open("index.html", "w", encoding="utf-8").write(new)
    print("applied:", read(new))
