#!/usr/bin/env python3
"""
Generator Presentasi Tutorial Klien & End-User (.pptx) per Modul.

Membaca seluruh spesifikasi modul dari:
    docs/tutorial-ppt/modules/modul-*.json

Menghasilkan 1 file .pptx siap pakai per modul di:
    docs/tutorial-ppt/pptx/Modul_XX_*.pptx

Jika gambar screenshot asli tersedia di:
    docs/tutorial-ppt/screenshots/<nama-file>.png
skrip akan otomatis menyisipkan gambar tersebut ke dalam frame screenshot.
Jika belum tersedia, skrip menampilkan frame placeholder berlabel [SCREENSHOT: ...].

Cara menjalankan:
    pip install python-pptx
    python scripts/generate_tutorial_pptx.py
"""

from __future__ import annotations

import json
import re
from pathlib import Path
from typing import Any

from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.enum.dml import MSO_LINE_DASH_STYLE
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import MSO_ANCHOR, PP_ALIGN
from pptx.util import Inches, Pt

ROOT_DIR = Path(__file__).resolve().parent.parent
MODULES_DIR = ROOT_DIR / "docs" / "tutorial-ppt" / "modules"
SCREENSHOTS_DIR = ROOT_DIR / "docs" / "tutorial-ppt" / "screenshots"
OUTPUT_PPTX_DIR = ROOT_DIR / "docs" / "tutorial-ppt" / "pptx"

FONT_NAME = "Segoe UI"
COLOR_DARK = RGBColor(0x0F, 0x17, 0x2A)
COLOR_SLATE_800 = RGBColor(0x1E, 0x29, 0x3B)
COLOR_SLATE_600 = RGBColor(0x47, 0x55, 0x69)
COLOR_SLATE_400 = RGBColor(0x94, 0xA3, 0xB8)
COLOR_SLATE_200 = RGBColor(0xE2, 0xE8, 0xF0)
COLOR_SLATE_100 = RGBColor(0xF1, 0xF5, 0xF9)
COLOR_BG = RGBColor(0xF8, 0xFA, 0xFC)
COLOR_WHITE = RGBColor(0xFF, 0xFF, 0xFF)
COLOR_RED = RGBColor(0xDC, 0x26, 0x26)
COLOR_RED_BG = RGBColor(0xFE, 0xF2, 0xF2)
COLOR_SKY = RGBColor(0x02, 0x84, 0xC7)
COLOR_SKY_BG = RGBColor(0xF0, 0xF9, 0xFF)
COLOR_AMBER = RGBColor(0xD9, 0x77, 0x06)
COLOR_AMBER_BG = RGBColor(0xFF, 0xFB, 0xEB)
COLOR_EMERALD = RGBColor(0x05, 0x96, 0x69)
COLOR_EMERALD_BG = RGBColor(0xEC, 0xFD, 0xF5)


def hex_to_rgb(hex_str: str) -> RGBColor:
    clean = hex_str.strip().lstrip("#")
    return RGBColor(int(clean[0:2], 16), int(clean[2:4], 16), int(clean[4:6], 16))


def set_slide_bg(slide: Any, color: RGBColor) -> None:
    fill = slide.background.fill
    fill.solid()
    fill.fore_color.rgb = color


def add_rect(
    slide: Any,
    left: float,
    top: float,
    width: float,
    height: float,
    fill_color: RGBColor,
    line_color: RGBColor | None = None,
    line_width_pt: float = 0.75,
    rounded: bool = False,
    dashed: bool = False,
) -> Any:
    shape_type = MSO_SHAPE.ROUNDED_RECTANGLE if rounded else MSO_SHAPE.RECTANGLE
    shape = slide.shapes.add_shape(
        shape_type, Inches(left), Inches(top), Inches(width), Inches(height)
    )
    shape.fill.solid()
    shape.fill.fore_color.rgb = fill_color
    if line_color is not None:
        shape.line.color.rgb = line_color
        shape.line.width = Pt(line_width_pt)
        if dashed:
            shape.line.dash_style = MSO_LINE_DASH_STYLE.DASH
    else:
        shape.line.fill.background()
    return shape


def add_textbox(
    slide: Any,
    left: float,
    top: float,
    width: float,
    height: float,
    text: str,
    font_size: float = 11,
    bold: bool = False,
    color: RGBColor = COLOR_DARK,
    align: PP_ALIGN = PP_ALIGN.LEFT,
    valign: MSO_ANCHOR = MSO_ANCHOR.TOP,
) -> Any:
    box = slide.shapes.add_textbox(Inches(left), Inches(top), Inches(width), Inches(height))
    tf = box.text_frame
    tf.word_wrap = True
    tf.vertical_anchor = valign
    tf.margin_left = Inches(0.04)
    tf.margin_right = Inches(0.04)
    tf.margin_top = Inches(0.02)
    tf.margin_bottom = Inches(0.02)
    p = tf.paragraphs[0]
    p.alignment = align
    run = p.add_run()
    run.text = text
    run.font.name = FONT_NAME
    run.font.size = Pt(font_size)
    run.font.bold = bold
    run.font.color.rgb = color
    return box


def add_footer(slide: Any, module_name: str, version: str, slide_no: int, total_slides: int) -> None:
    add_textbox(
        slide,
        0.45,
        7.15,
        9.5,
        0.28,
        f"{module_name}  •  {version}",
        font_size=8.5,
        color=COLOR_SLATE_600,
    )
    add_textbox(
        slide,
        10.5,
        7.15,
        2.38,
        0.28,
        f"Slide {slide_no} / {total_slides}",
        font_size=8.5,
        bold=True,
        color=COLOR_SLATE_600,
        align=PP_ALIGN.RIGHT,
    )


def extract_screenshot_filename(tag: str) -> str | None:
    match = re.search(r"\[SCREENSHOT:\s*([^\]]+)\]", tag)
    return match.group(1).strip() if match else None


def build_cover_slide(prs: Presentation, mod: dict[str, Any], accent: RGBColor, total_slides: int) -> None:
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    set_slide_bg(slide, COLOR_DARK)

    # Left vertical accent bar & subtle right panel
    add_rect(slide, 0, 0, 0.24, 7.5, accent)
    add_rect(slide, 10.6, 0, 2.733, 7.5, COLOR_SLATE_800)
    add_rect(slide, 10.6, 0, 0.06, 7.5, accent)

    # Module pill badge
    pill = add_rect(slide, 0.75, 0.85, 2.1, 0.44, accent, rounded=True)
    tf = pill.text_frame
    tf.vertical_anchor = MSO_ANCHOR.MIDDLE
    p = tf.paragraphs[0]
    p.alignment = PP_ALIGN.CENTER
    r = p.add_run()
    r.text = f"MODUL {mod['module_no']}"
    r.font.name = FONT_NAME
    r.font.size = Pt(12)
    r.font.bold = True
    r.font.color.rgb = COLOR_WHITE

    # Title & Guide Subtitle
    add_textbox(slide, 0.75, 1.55, 9.4, 1.75, mod["module_name"], font_size=30, bold=True, color=COLOR_WHITE)
    add_textbox(slide, 0.75, 3.35, 9.2, 1.0, mod["guide_title"], font_size=15, color=COLOR_SLATE_200)

    # Metadata panel
    add_rect(slide, 0.75, 4.75, 9.4, 1.7, COLOR_SLATE_800, line_color=COLOR_SLATE_600, rounded=True)
    add_textbox(slide, 1.0, 4.92, 5.8, 0.3, "TARGET ROLE PENGGUNA", font_size=9.5, bold=True, color=COLOR_SLATE_400)
    add_textbox(slide, 1.0, 5.25, 5.9, 1.05, mod["target_roles"], font_size=12, bold=True, color=COLOR_WHITE)

    add_textbox(slide, 7.2, 4.92, 2.7, 0.3, "VERSI & CAKUPAN", font_size=9.5, bold=True, color=COLOR_SLATE_400)
    add_textbox(
        slide,
        7.2,
        5.25,
        2.7,
        1.05,
        f"{mod['version']}\n{len(mod['steps'])} Langkah Praktis ({total_slides} Slide)",
        font_size=11.5,
        color=COLOR_SLATE_200,
    )

    # Right decorative summary column
    add_textbox(slide, 10.9, 1.15, 2.15, 0.4, "PANDUAN KLIEN", font_size=10, bold=True, color=COLOR_SLATE_400)
    add_textbox(
        slide,
        10.9,
        1.6,
        2.15,
        3.2,
        "• Alur langkah demi langkah\n\n• 1 slide = 1 aksi spesifik\n\n• Penanda panah & sorotan UI\n\n• Contoh input & validasi bisnis",
        font_size=10.5,
        color=COLOR_SLATE_200,
    )

    add_textbox(
        slide,
        0.75,
        6.9,
        9.5,
        0.35,
        "Enterprise Multi-Branch Sales & Distribution SaaS  •  Materi Pelatihan & Demo End-User",
        font_size=9.5,
        color=COLOR_SLATE_400,
    )


def build_overview_slide(prs: Presentation, mod: dict[str, Any], accent: RGBColor, total_slides: int) -> None:
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    set_slide_bg(slide, COLOR_BG)

    # Header bar
    add_rect(slide, 0, 0, 13.333, 0.92, COLOR_DARK)
    add_rect(slide, 0, 0.92, 13.333, 0.06, accent)
    add_textbox(slide, 0.45, 0.14, 9.8, 0.4, "Fungsi & Isi Modul", font_size=21, bold=True, color=COLOR_WHITE)
    add_textbox(slide, 0.45, 0.56, 9.8, 0.3, mod["module_name"], font_size=11, color=COLOR_SLATE_200)

    badge = add_rect(slide, 11.15, 0.23, 1.72, 0.44, accent, rounded=True)
    tf = badge.text_frame
    tf.vertical_anchor = MSO_ANCHOR.MIDDLE
    p = tf.paragraphs[0]
    p.alignment = PP_ALIGN.CENTER
    r = p.add_run()
    r.text = f"MODUL {mod['module_no']}"
    r.font.name = FONT_NAME
    r.font.size = Pt(11)
    r.font.bold = True
    r.font.color.rgb = COLOR_WHITE

    # Purpose card
    add_rect(slide, 0.45, 1.18, 12.43, 1.45, COLOR_WHITE, line_color=COLOR_SLATE_200, rounded=True)
    add_rect(slide, 0.45, 1.18, 0.12, 1.45, accent)
    add_textbox(slide, 0.72, 1.28, 11.9, 0.3, "RINGKASAN KEGUNAAN MODUL", font_size=10, bold=True, color=accent)
    add_textbox(slide, 0.72, 1.58, 11.95, 0.95, mod["overview"]["purpose"], font_size=12, color=COLOR_DARK)

    # Left card: Sub-features
    add_rect(slide, 0.45, 2.85, 6.08, 4.12, COLOR_WHITE, line_color=COLOR_SLATE_200, rounded=True)
    add_rect(slide, 0.45, 2.85, 6.08, 0.45, COLOR_SLATE_100)
    add_textbox(slide, 0.65, 2.93, 5.7, 0.3, "DAFTAR SUB-FITUR & HALAMAN", font_size=10.5, bold=True, color=COLOR_DARK)
    sub_box = slide.shapes.add_textbox(Inches(0.65), Inches(3.42), Inches(5.7), Inches(3.42))
    sub_tf = sub_box.text_frame
    sub_tf.word_wrap = True
    for idx, item in enumerate(mod["overview"]["sub_features"]):
        para = sub_tf.paragraphs[0] if idx == 0 else sub_tf.add_paragraph()
        para.space_after = Pt(7)
        run = para.add_run()
        run.text = f"▸  {item}"
        run.font.name = FONT_NAME
        run.font.size = Pt(10.5)
        run.font.color.rgb = COLOR_SLATE_800

    # Right card: Prerequisites
    add_rect(slide, 6.80, 2.85, 6.08, 4.12, COLOR_WHITE, line_color=COLOR_SLATE_200, rounded=True)
    add_rect(slide, 6.80, 2.85, 6.08, 0.45, COLOR_SLATE_100)
    add_textbox(slide, 7.0, 2.93, 5.7, 0.3, "KONDISI & DATA AWAL (PRASYARAT)", font_size=10.5, bold=True, color=COLOR_DARK)
    pre_box = slide.shapes.add_textbox(Inches(7.0), Inches(3.42), Inches(5.7), Inches(2.55))
    pre_tf = pre_box.text_frame
    pre_tf.word_wrap = True
    for idx, item in enumerate(mod["overview"]["prerequisites"]):
        para = pre_tf.paragraphs[0] if idx == 0 else pre_tf.add_paragraph()
        para.space_after = Pt(8)
        run = para.add_run()
        run.text = f"{idx + 1}.  {item}"
        run.font.name = FONT_NAME
        run.font.size = Pt(10.5)
        run.font.color.rgb = COLOR_SLATE_800

    # Summary strip inside right card
    add_rect(slide, 7.0, 6.18, 5.68, 0.58, COLOR_SKY_BG, line_color=COLOR_SKY, rounded=True)
    add_textbox(
        slide,
        7.15,
        6.27,
        5.38,
        0.4,
        f"Total Alur Operasional: {len(mod['steps'])} Langkah Detail Berurutan (Slide 3 – {total_slides})",
        font_size=10,
        bold=True,
        color=COLOR_SKY,
        valign=MSO_ANCHOR.MIDDLE,
    )

    add_footer(slide, mod["module_name"], mod["version"], 2, total_slides)


def build_step_slide(
    prs: Presentation,
    mod: dict[str, Any],
    step: dict[str, Any],
    accent: RGBColor,
    slide_no: int,
    total_slides: int,
) -> None:
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    set_slide_bg(slide, COLOR_BG)
    total_steps = len(mod["steps"])

    # Top white header bar + bottom accent line
    add_rect(slide, 0, 0, 13.333, 0.92, COLOR_WHITE)
    add_rect(slide, 0, 0.92, 13.333, 0.05, accent)

    # Step badge
    step_badge = add_rect(slide, 0.45, 0.18, 1.75, 0.52, accent, rounded=True)
    tf = step_badge.text_frame
    tf.vertical_anchor = MSO_ANCHOR.MIDDLE
    p = tf.paragraphs[0]
    p.alignment = PP_ALIGN.CENTER
    r = p.add_run()
    r.text = f"LANGKAH {step['step_no']} / {total_steps}"
    r.font.name = FONT_NAME
    r.font.size = Pt(10.5)
    r.font.bold = True
    r.font.color.rgb = COLOR_WHITE

    add_textbox(slide, 2.35, 0.14, 6.75, 0.64, step["title"], font_size=15.5, bold=True, color=COLOR_DARK, valign=MSO_ANCHOR.MIDDLE)

    # Screen & Route pill on right
    add_rect(slide, 9.25, 0.14, 3.63, 0.64, COLOR_SLATE_100, line_color=COLOR_SLATE_200, rounded=True)
    add_textbox(slide, 9.38, 0.18, 3.38, 0.30, step["screen_name"], font_size=9, bold=True, color=COLOR_DARK)
    add_textbox(slide, 9.38, 0.47, 3.38, 0.25, f"URL: {step['route']}", font_size=8.5, color=accent)

    # Left Column — Screenshot Frame (or real image if present)
    shot_file = extract_screenshot_filename(step["screenshot"])
    shot_path = SCREENSHOTS_DIR / shot_file if shot_file else None
    if shot_path and shot_path.exists():
        add_rect(slide, 0.45, 1.12, 6.45, 3.90, COLOR_WHITE, line_color=COLOR_SLATE_200, rounded=True)
        slide.shapes.add_picture(str(shot_path), Inches(0.55), Inches(1.22), width=Inches(6.25), height=Inches(3.70))
    else:
        add_rect(slide, 0.45, 1.12, 6.45, 3.90, COLOR_SLATE_100, line_color=COLOR_SLATE_400, line_width_pt=1.5, rounded=True, dashed=True)
        add_textbox(slide, 0.65, 1.95, 6.05, 0.35, "PLACEHOLDER TANGKAPAN LAYAR", font_size=10, bold=True, color=COLOR_SLATE_600, align=PP_ALIGN.CENTER)
        add_textbox(slide, 0.65, 2.40, 6.05, 0.55, step["screenshot"], font_size=14, bold=True, color=accent, align=PP_ALIGN.CENTER)
        add_textbox(
            slide,
            0.75,
            3.05,
            5.85,
            0.75,
            f"Layar: {step['screen_name']}\nRute: {step['route']}",
            font_size=10,
            color=COLOR_SLATE_600,
            align=PP_ALIGN.CENTER,
        )
        add_textbox(
            slide,
            0.75,
            4.35,
            5.85,
            0.45,
            "Tip: Simpan file PNG dengan nama di atas ke docs/tutorial-ppt/screenshots/ lalu jalankan ulang generator.",
            font_size=8.5,
            color=COLOR_SLATE_400,
            align=PP_ALIGN.CENTER,
        )

    # Left Column — Arrow & Highlight Guide Card
    add_rect(slide, 0.45, 5.14, 6.45, 1.92, COLOR_RED_BG, line_color=COLOR_RED, rounded=True)
    add_rect(slide, 0.45, 5.14, 0.12, 1.92, COLOR_RED)
    add_textbox(slide, 0.70, 5.22, 6.05, 0.28, "PANDUAN PENANDA PANAH & SOROTAN UI", font_size=9.5, bold=True, color=COLOR_RED)

    arrow = step["arrow_guide"]
    arrow_box = slide.shapes.add_textbox(Inches(0.70), Inches(5.52), Inches(6.05), Inches(1.48))
    atf = arrow_box.text_frame
    atf.word_wrap = True
    rows = [
        ("Elemen Tujuan: ", arrow["target_element"]),
        ("Posisi di Layar: ", arrow["position"]),
        ("Arah Panah: ", arrow["direction"]),
    ]
    for idx, (label, val) in enumerate(rows):
        para = atf.paragraphs[0] if idx == 0 else atf.add_paragraph()
        para.space_after = Pt(4)
        r1 = para.add_run()
        r1.text = label
        r1.font.name = FONT_NAME
        r1.font.size = Pt(9.5)
        r1.font.bold = True
        r1.font.color.rgb = COLOR_DARK
        r2 = para.add_run()
        r2.text = val
        r2.font.name = FONT_NAME
        r2.font.size = Pt(9.5)
        r2.font.color.rgb = COLOR_SLATE_800

    # Right Column — 4 Stacked Instruction Cards
    instr = step["instruction"]
    cards = [
        (1.12, 1.55, "1. AKSI / INSTRUKSI DETAIL", instr["action"], COLOR_WHITE, accent, COLOR_SLATE_200),
        (2.79, 1.30, "2. CONTOH INPUT", instr["example_input"], COLOR_SKY_BG, COLOR_SKY, COLOR_SKY),
        (4.21, 1.40, "3. VALIDASI & PERINGATAN", instr["validation"], COLOR_AMBER_BG, COLOR_AMBER, COLOR_AMBER),
        (5.73, 1.33, "4. RESPONS SISTEM", instr["system_response"], COLOR_EMERALD_BG, COLOR_EMERALD, COLOR_EMERALD),
    ]
    for top, height, header, body, bg, bar_color, border_color in cards:
        add_rect(slide, 7.10, top, 5.78, height, bg, line_color=border_color, line_width_pt=0.75, rounded=True)
        add_rect(slide, 7.10, top, 0.11, height, bar_color)
        add_textbox(slide, 7.32, top + 0.08, 5.42, 0.25, header, font_size=9, bold=True, color=bar_color)
        add_textbox(slide, 7.32, top + 0.34, 5.42, height - 0.40, body, font_size=10, color=COLOR_DARK)

    add_footer(slide, mod["module_name"], mod["version"], slide_no, total_slides)


def generate_module_pptx(json_path: Path) -> Path:
    mod = json.loads(json_path.read_text(encoding="utf-8"))
    prs = Presentation()
    prs.slide_width = Inches(13.333)
    prs.slide_height = Inches(7.5)

    accent = hex_to_rgb(mod.get("accent_hex", "1D4ED8"))
    total_slides = 2 + len(mod["steps"])

    build_cover_slide(prs, mod, accent, total_slides)
    build_overview_slide(prs, mod, accent, total_slides)
    for idx, step in enumerate(mod["steps"], start=3):
        build_step_slide(prs, mod, step, accent, idx, total_slides)

    OUTPUT_PPTX_DIR.mkdir(parents=True, exist_ok=True)
    out_path = OUTPUT_PPTX_DIR / mod["pptx_filename"]
    prs.save(str(out_path))
    return out_path


def main() -> None:
    module_files = sorted(MODULES_DIR.glob("modul-*.json"))
    if not module_files:
        raise SystemExit(f"Tidak ada file JSON modul di {MODULES_DIR}")

    print(f"Memproses {len(module_files)} modul dari {MODULES_DIR}...")
    for path in module_files:
        out = generate_module_pptx(path)
        print(f"  [OK] {out.relative_to(ROOT_DIR)}")
    print("Selesai! Seluruh file .pptx berhasil dibuat.")


if __name__ == "__main__":
    main()
