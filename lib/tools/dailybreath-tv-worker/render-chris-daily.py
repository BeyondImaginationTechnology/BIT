import argparse
import bmesh
import math
import os
import re
import shutil
import struct
import subprocess
import sys
import tempfile
import textwrap
import unicodedata
import bpy
from mathutils import Vector

# Mouth center vertex index on Chris_Rigged_Body rest mesh (rest=(-0.0010, -0.1099, 0.7531))
MOUTH_CENTER_VERTEX_INDEX = 9485
BASE_RIG_SCALE = 1.62

# Standard Arabic contextual letter forms: char -> (isolated, final, initial, medial)
# Right-joining-only letters have initial=None, medial=None.
ARABIC_FORMS = {
    "\u0621": ("\uFE80", None, None, None),          # Hamza
    "\u0622": ("\uFE81", "\uFE82", None, None),      # Alef Madda
    "\u0623": ("\uFE83", "\uFE84", None, None),      # Alef Hamza Above
    "\u0624": ("\uFE85", "\uFE86", None, None),      # Waw Hamza
    "\u0625": ("\uFE87", "\uFE88", None, None),      # Alef Hamza Below
    "\u0626": ("\uFE89", "\uFE8A", "\uFE8B", "\uFE8C"),  # Yeh Hamza
    "\u0627": ("\uFE8D", "\uFE8E", None, None),      # Alef
    "\u0628": ("\uFE8F", "\uFE90", "\uFE91", "\uFE92"),  # Beh
    "\u0629": ("\uFE93", "\uFE94", None, None),      # Teh Marbuta
    "\u062A": ("\uFE95", "\uFE96", "\uFE97", "\uFE98"),  # Teh
    "\u062B": ("\uFE99", "\uFE9A", "\uFE9B", "\uFE9C"),  # Theh
    "\u062C": ("\uFE9D", "\uFE9E", "\uFE9F", "\uFEA0"),  # Jeem
    "\u062D": ("\uFEA1", "\uFEA2", "\uFEA3", "\uFEA4"),  # Hah
    "\u062E": ("\uFEA5", "\uFEA6", "\uFEA7", "\uFEA8"),  # Khah
    "\u062F": ("\uFEA9", "\uFEAA", None, None),      # Dal
    "\u0630": ("\uFEAB", "\uFEAC", None, None),      # Thal
    "\u0631": ("\uFEAD", "\uFEAE", None, None),      # Reh
    "\u0632": ("\uFEAF", "\uFEB0", None, None),      # Zain
    "\u0633": ("\uFEB1", "\uFEB2", "\uFEB3", "\uFEB4"),  # Seen
    "\u0634": ("\uFEB5", "\uFEB6", "\uFEB7", "\uFEB8"),  # Sheen
    "\u0635": ("\uFEB9", "\uFEBA", "\uFEBB", "\uFEBC"),  # Sad
    "\u0636": ("\uFEBD", "\uFEBE", "\uFEBF", "\uFEC0"),  # Dad
    "\u0637": ("\uFEC1", "\uFEC2", "\uFEC3", "\uFEC4"),  # Tah
    "\u0638": ("\uFEC5", "\uFEC6", "\uFEC7", "\uFEC8"),  # Zah
    "\u0639": ("\uFEC9", "\uFECA", "\uFECB", "\uFECC"),  # Ain
    "\u063A": ("\uFECD", "\uFECE", "\uFECF", "\uFED0"),  # Ghain
    "\u0641": ("\uFED1", "\uFED2", "\uFED3", "\uFED4"),  # Feh
    "\u0642": ("\uFED5", "\uFED6", "\uFED7", "\uFED8"),  # Qaf
    "\u0643": ("\uFED9", "\uFEDA", "\uFEDB", "\uFEDC"),  # Kaf
    "\u0644": ("\uFEDD", "\uFEDE", "\uFEDF", "\uFEE0"),  # Lam
    "\u0645": ("\uFEE1", "\uFEE2", "\uFEE3", "\uFEE4"),  # Meem
    "\u0646": ("\uFEE5", "\uFEE6", "\uFEE7", "\uFEE8"),  # Noon
    "\u0647": ("\uFEE9", "\uFEEA", "\uFEEB", "\uFEEC"),  # Heh
    "\u0648": ("\uFEED", "\uFEEE", None, None),      # Waw
    "\u0649": ("\uFEEF", "\uFEF0", None, None),      # Alef Maksura
    "\u064A": ("\uFEF1", "\uFEF2", "\uFEF3", "\uFEF4"),  # Yeh
}

LAM_ALEF_LIGATURES = {
    "\u0622": ("\uFEF5", "\uFEF6"),  # Lam + Alef Madda (isolated, final)
    "\u0623": ("\uFEF7", "\uFEF8"),  # Lam + Alef Hamza Above
    "\u0625": ("\uFEF9", "\uFEFA"),  # Lam + Alef Hamza Below
    "\u0627": ("\uFEFB", "\uFEFC"),  # Lam + Alef
}


def _has_rtl(text: str) -> bool:
    return any("\u0590" <= ch <= "\u08FF" for ch in text)


def _normalize_arabic_for_font(text: str) -> str:
    """Normalize Uthmani Quranic orthography to standard connected Arabic supported by system Unicode TTFs."""
    text = (
        text.replace("\u0671", "\u0627")  # Alef Wasla -> Alef
        .replace("\u06CC", "\u064A")      # Farsi Yeh -> Arabic Yeh
        .replace("\u06A9", "\u0643")      # Keheh -> Kaf
        .replace("\u06BE", "\u0647")      # Heh Doachashmee -> Heh
        .replace("\u0640", "")            # Tatweel kashida (prevents broken gaps around superscript alef)
        .replace("\u0670", "")            # Superscript Alef
        .replace("\u05C3", ":")           # Hebrew Sof Pasuk -> colon if font lacks U+05C3
    )
    cleaned = []
    for ch in text:
        code = ord(ch)
        if 0x06D6 <= code <= 0x06ED or 0x0610 <= code <= 0x061A:
            continue
        if unicodedata.category(ch) == "Mn":
            continue
        cleaned.append(ch)
    return re.sub(r"\s+", " ", "".join(cleaned)).strip()


def _can_join_after(ch: str) -> bool:
    forms = ARABIC_FORMS.get(ch)
    return bool(forms and forms[2] is not None)


def _can_join_before(ch: str) -> bool:
    return ch in ARABIC_FORMS and ch != "\u0621"


def _shape_arabic_word(text: str) -> str:
    chars = list(text)
    out = []
    i = 0
    n = len(chars)
    while i < n:
        ch = chars[i]
        prev_joins = i > 0 and _can_join_after(chars[i - 1])
        # Check Lam-Alef ligature
        if ch == "\u0644" and i + 1 < n and chars[i + 1] in LAM_ALEF_LIGATURES:
            iso_lig, fin_lig = LAM_ALEF_LIGATURES[chars[i + 1]]
            out.append(fin_lig if prev_joins else iso_lig)
            i += 2
            continue
        forms = ARABIC_FORMS.get(ch)
        if not forms:
            out.append(ch)
            i += 1
            continue
        next_joins = (i + 1 < n) and _can_join_after(ch) and _can_join_before(chars[i + 1])
        iso, fin, ini, med = forms
        if prev_joins and next_joins and med:
            out.append(med)
        elif prev_joins and fin:
            out.append(fin)
        elif next_joins and ini:
            out.append(ini)
        else:
            out.append(iso)
        i += 1
    return "".join(out)


def _visual_rtl_line(line: str) -> str:
    """Convert a logical RTL line (with shaped Arabic/Hebrew + optional LTR digits/Latin) into visual LTR order."""
    tokens = re.findall(r"[A-Za-z0-9]+(?::[A-Za-z0-9]+)*|\s+|[^\sA-Za-z0-9]+", line)
    visual_parts = []
    for tok in reversed(tokens):
        if re.match(r"^[A-Za-z0-9]+(?::[A-Za-z0-9]+)*$", tok) or tok.isspace():
            visual_parts.append(tok)
        else:
            visual_parts.append(tok[::-1])
    return "".join(visual_parts)


def format_board_text(text: str, wrap_width: int = 38, uppercase_ltr: bool = False) -> tuple[str, bool]:
    """Wrap and shape LTR or RTL (Hebrew/Arabic) text for Blender's 3D FONT renderer."""
    raw = text.strip()
    if not raw:
        return "", False
    is_rtl = _has_rtl(raw)
    if not is_rtl:
        if uppercase_ltr:
            raw = raw.upper()
        wrapped = textwrap.fill(raw, width=wrap_width) if wrap_width > 0 else raw
        return wrapped, False

    norm = _normalize_arabic_for_font(raw)
    shaped = _shape_arabic_word(norm)
    logical_lines = textwrap.wrap(shaped, width=wrap_width) if wrap_width > 0 else [shaped]
    visual_lines = [_visual_rtl_line(ln) for ln in logical_lines]
    return "\n".join(visual_lines), True


def _load_unicode_font(bold: bool = False):
    """Load a system TrueType font with Latin + Hebrew + Arabic coverage so RTL scripts never render blank."""
    win_candidates = (
        [r"C:\Windows\Fonts\arialbd.ttf", r"C:\Windows\Fonts\segoeuib.ttf", r"C:\Windows\Fonts\tahomabd.ttf"]
        if bold
        else [r"C:\Windows\Fonts\arial.ttf", r"C:\Windows\Fonts\segoeui.ttf", r"C:\Windows\Fonts\tahoma.ttf"]
    )
    linux_candidates = [
        "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf" if bold else "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf",
        "/usr/share/fonts/truetype/noto/NotoSans-Regular.ttf",
        "/usr/share/fonts/truetype/freefont/FreeSans.ttf",
    ]
    for path in win_candidates + linux_candidates:
        if os.path.isfile(path):
            try:
                return bpy.data.fonts.load(path, check_existing=True)
            except Exception:
                continue
    return None


def parse_args():
    values = sys.argv[sys.argv.index("--") + 1:] if "--" in sys.argv else []
    parser = argparse.ArgumentParser(
        description="Render Chris, Dovi, or Moe presenting the Daily Breath reading in Blender 5.2."
    )
    parser.add_argument("--audio", required=True)
    parser.add_argument("--output", required=True)
    parser.add_argument("--reference", required=True)
    parser.add_argument("--passage", default="")
    parser.add_argument("--tradition", default="bible", choices=["bible", "torah", "quran"])
    parser.add_argument("--fps", type=int, default=12)
    parser.add_argument("--width", type=int, default=960)
    parser.add_argument("--height", type=int, default=540)
    return parser.parse_args(values)


def _make_mat(name: str, color: tuple, roughness: float = 0.55, metallic: float = 0.0):
    mat = bpy.data.materials.get(name) or bpy.data.materials.new(name)
    mat.use_nodes = True
    bsdf = mat.node_tree.nodes.get("Principled BSDF")
    if bsdf:
        bsdf.inputs["Base Color"].default_value = (*color, 1.0)
        bsdf.inputs["Roughness"].default_value = roughness
        if "Metallic" in bsdf.inputs:
            bsdf.inputs["Metallic"].default_value = metallic
    return mat


def _set_existing_mat_color(mat_name: str, color: tuple, roughness: float | None = None) -> None:
    mat = bpy.data.materials.get(mat_name)
    if mat and mat.use_nodes:
        bsdf = mat.node_tree.nodes.get("Principled BSDF")
        if bsdf:
            bsdf.inputs["Base Color"].default_value = (*color, 1.0)
            if roughness is not None and "Roughness" in bsdf.inputs:
                bsdf.inputs["Roughness"].default_value = roughness


def _ensure_rest_attributes(mesh) -> None:
    """Store exact rest-pose coordinates (rx + 0.5, ry + 0.5, rz) on Chris_Rigged_Body."""
    if "DB_RestPos" in mesh.color_attributes:
        mesh.color_attributes.remove(mesh.color_attributes["DB_RestPos"])
    attr = mesh.color_attributes.new(name="DB_RestPos", type="FLOAT_COLOR", domain="POINT")
    flat = [0.0] * (len(mesh.vertices) * 4)
    for i, v in enumerate(mesh.vertices):
        base = i * 4
        flat[base] = v.co.x + 0.5
        flat[base + 1] = v.co.y + 0.5
        flat[base + 2] = v.co.z
        flat[base + 3] = 1.0
    attr.data.foreach_set("color", flat)


def _snode(nt, node_type: str, label: str = ""):
    n = nt.nodes.new(node_type)
    if label:
        n.label = label
    return n


def _math_op(nt, op: str, a=None, b=None, clamp: bool = False):
    n = nt.nodes.new("ShaderNodeMath")
    n.operation = op
    n.use_clamp = clamp
    if a is not None:
        if isinstance(a, (int, float)):
            n.inputs[0].default_value = float(a)
        else:
            nt.links.new(a, n.inputs[0])
    if b is not None:
        if isinstance(b, (int, float)):
            n.inputs[1].default_value = float(b)
        else:
            nt.links.new(b, n.inputs[1])
    return n.outputs["Value"]


def apply_presenter_appearance(tradition: str) -> None:
    """Apply rich HSV sweater color, cohesive dark espresso hair/eyebrows, and groomed facial hair."""
    body = bpy.data.objects.get("Chris_Rigged_Body")
    if not body or body.type != "MESH":
        return

    _ensure_rest_attributes(body.data)

    mat = bpy.data.materials.get("tripo_mat_6f7facd5")
    if not mat or not mat.use_nodes:
        return
    nt = mat.node_tree
    bsdf = nt.nodes.get("Principled BSDF")
    if not bsdf:
        return

    base_tex_node = None
    for n in list(nt.nodes):
        if n.name.startswith("DB_Proc_"):
            nt.nodes.remove(n)
        elif n.type == "TEX_IMAGE" and n.image and "BaseColor" in (n.image.filepath or n.image.name):
            base_tex_node = n
    if base_tex_node is None:
        for n in nt.nodes:
            if n.type == "TEX_IMAGE":
                base_tex_node = n
                break
    if base_tex_node is None:
        return

    def tag(node):
        node.name = f"DB_Proc_{node.name}"
        return node

    def pmath(op, a=None, b=None, clamp=False):
        out = _math_op(nt, op, a, b, clamp)
        nt.nodes[-1].name = f"DB_Proc_{nt.nodes[-1].name}"
        return out

    def psmooth(e0, e1, x_sock):
        inv_span = 1.0 / (e1 - e0) if abs(e1 - e0) > 1e-6 else 1e6
        sub = pmath("SUBTRACT", x_sock, e0)
        t = pmath("MULTIPLY", sub, inv_span, clamp=True)
        t2 = pmath("MULTIPLY", t, t)
        two_t = pmath("MULTIPLY", t, 2.0)
        three_minus = pmath("SUBTRACT", 3.0, two_t)
        return pmath("MULTIPLY", t2, three_minus, clamp=True)

    orig_color = base_tex_node.outputs["Color"]

    attr_node = tag(_snode(nt, "ShaderNodeAttribute", "RestPos"))
    attr_node.attribute_name = "DB_RestPos"
    sep_rest = tag(_snode(nt, "ShaderNodeSeparateXYZ", "SepRest"))
    nt.links.new(attr_node.outputs["Color"], sep_rest.inputs["Vector"])

    rx = pmath("SUBTRACT", sep_rest.outputs["X"], 0.5)
    ry = pmath("SUBTRACT", sep_rest.outputs["Y"], 0.5)
    rz = sep_rest.outputs["Z"]

    dx = pmath("ADD", rx, 0.0010)
    abs_dx = pmath("ABSOLUTE", dx)
    dx2 = pmath("MULTIPLY", dx, dx)

    sep_hsv = tag(_snode(nt, "ShaderNodeSeparateColor", "SepHSV"))
    sep_hsv.mode = "HSV"
    nt.links.new(orig_color, sep_hsv.inputs["Color"])
    orig_h = sep_hsv.outputs[0]
    orig_s = sep_hsv.outputs[1]
    orig_v = sep_hsv.outputs[2]

    # -------------------------------------------------------------------------
    # 1. SELECTIVE HSV SWEATER RECOLOR (leaves white shirt & skin intact)
    # -------------------------------------------------------------------------
    sweater_styles = {
        "bible": (0.395, 0.12, 0.70, 0.78),
        "torah": (0.622, 0.28, 0.86, 0.66),
        "quran": (0.905, 0.24, 0.80, 0.68),
    }
    target_hue, sat_add, sat_min, val_mul = sweater_styles.get(tradition, sweater_styles["bible"])

    h_low = psmooth(0.135, 0.175, orig_h)
    h_high = psmooth(0.55, 0.50, orig_h)
    s_gate = psmooth(0.11, 0.20, orig_s)
    z_torso = psmooth(0.775, 0.750, rz)

    green_mask = pmath("MULTIPLY", pmath("MULTIPLY", h_low, h_high), pmath("MULTIPLY", s_gate, z_torso), clamp=True)

    boosted_s = pmath("ADD", pmath("MULTIPLY", orig_s, 1.15), sat_add, clamp=True)
    final_s = pmath("MAXIMUM", boosted_s, sat_min)
    crevice_s = pmath("MULTIPLY", final_s, psmooth(0.002, 0.018, orig_v), clamp=True)
    final_v = pmath("MULTIPLY", orig_v, val_mul, clamp=True)

    comb_hsv = tag(_snode(nt, "ShaderNodeCombineColor", "CombSweaterHSV"))
    comb_hsv.mode = "HSV"
    comb_hsv.inputs[0].default_value = target_hue
    nt.links.new(crevice_s, comb_hsv.inputs[1])
    nt.links.new(final_v, comb_hsv.inputs[2])

    mix_sweater = tag(_snode(nt, "ShaderNodeMix", "MixSweater"))
    mix_sweater.data_type = "RGBA"
    mix_sweater.blend_type = "MIX"
    nt.links.new(green_mask, mix_sweater.inputs[0])
    nt.links.new(orig_color, mix_sweater.inputs[6])
    nt.links.new(comb_hsv.outputs[0], mix_sweater.inputs[7])
    after_sweater = mix_sweater.outputs[2]

    # -------------------------------------------------------------------------
    # 2. MATCH HAIR & EYEBROWS TO DARK ESPRESSO BEARD (preserves 3D hair highlights)
    #    Skin has Linear V >= 0.45; copper hair & eyebrows have Linear V <= 0.26!
    # -------------------------------------------------------------------------
    upper_head = psmooth(0.808, 0.818, rz)
    back_hair = pmath("MULTIPLY", psmooth(0.720, 0.740, rz), psmooth(-0.065, -0.040, ry), clamp=True)
    hair_region = pmath("MAXIMUM", upper_head, back_hair, clamp=True)
    # Exclude skin (V >= 0.45) and eye sclera; isolate darker copper hair/eyebrow texels (V < 0.28)
    dark_copper_texel = pmath("MULTIPLY", psmooth(0.32, 0.22, orig_v), psmooth(0.45, 0.58, orig_s), clamp=True)
    hair_recolor_mask = pmath("MULTIPLY", hair_region, dark_copper_texel, clamp=True)

    comb_hair_hsv = tag(_snode(nt, "ShaderNodeCombineColor", "CombEspressoHair"))
    comb_hair_hsv.mode = "HSV"
    comb_hair_hsv.inputs[0].default_value = 0.054  # Warm dark chocolate-espresso brown hue
    nt.links.new(pmath("MAXIMUM", pmath("MULTIPLY", orig_s, 0.88, clamp=True), 0.62), comb_hair_hsv.inputs[1])
    nt.links.new(pmath("MULTIPLY", orig_v, 0.38, clamp=True), comb_hair_hsv.inputs[2])

    mix_head_hair = tag(_snode(nt, "ShaderNodeMix", "MixEspressoHair"))
    mix_head_hair.data_type = "RGBA"
    mix_head_hair.blend_type = "MIX"
    nt.links.new(hair_recolor_mask, mix_head_hair.inputs[0])
    nt.links.new(after_sweater, mix_head_hair.inputs[6])
    nt.links.new(comb_hair_hsv.outputs[0], mix_head_hair.inputs[7])
    after_head_hair = mix_head_hair.outputs[2]

    # -------------------------------------------------------------------------
    # 3. GROOMED FACIAL HAIR (Beard + Sideburns + Arched Mustache + Soul Patch)
    # -------------------------------------------------------------------------
    front_face = psmooth(-0.044, -0.058, ry)

    jaw_bot_curve = pmath("ADD", 0.706, pmath("MULTIPLY", dx2, 3.2))
    above_neck = psmooth(-0.004, 0.006, pmath("SUBTRACT", rz, jaw_bot_curve))

    cheek_top_curve = pmath("ADD", 0.7355, pmath("MULTIPLY", dx2, 11.4))
    below_cheek = psmooth(0.005, -0.005, pmath("SUBTRACT", rz, cheek_top_curve))
    max_z_beard = psmooth(0.806, 0.794, rz)
    outer_width = psmooth(0.082, 0.072, abs_dx)

    jaw_beard = pmath(
        "MULTIPLY",
        pmath("MULTIPLY", above_neck, below_cheek),
        pmath("MULTIPLY", max_z_beard, outer_width),
        clamp=True,
    )

    stache_center_z = pmath("SUBTRACT", 0.7618, pmath("MULTIPLY", dx2, 6.2))
    stache_dz = pmath("ABSOLUTE", pmath("SUBTRACT", rz, stache_center_z))
    stache_vert = psmooth(0.0058, 0.0026, stache_dz)
    stache_horiz = psmooth(0.038, 0.030, abs_dx)
    mustache = pmath("MULTIPLY", stache_vert, stache_horiz, clamp=True)

    sp_z_top = psmooth(0.7485, 0.7445, rz)
    sp_z_bot = psmooth(0.732, 0.736, rz)
    sp_x = psmooth(0.0105, 0.0055, abs_dx)
    soul_patch = pmath("MULTIPLY", pmath("MULTIPLY", sp_z_top, sp_z_bot), sp_x, clamp=True)

    smile_z = pmath("ADD", 0.7525, pmath("MULTIPLY", dx2, 3.0))
    smile_dz = pmath("ABSOLUTE", pmath("SUBTRACT", rz, smile_z))
    in_mouth_z = psmooth(0.0055, 0.0028, smile_dz)
    in_mouth_x = psmooth(0.027, 0.021, abs_dx)
    mouth_cutout = pmath("SUBTRACT", 1.0, pmath("MULTIPLY", in_mouth_z, in_mouth_x), clamp=True)

    combined_hair_shape = pmath("MAXIMUM", jaw_beard, pmath("MAXIMUM", mustache, soul_patch), clamp=True)
    facial_hair_mask = pmath("MULTIPLY", pmath("MULTIPLY", combined_hair_shape, front_face), mouth_cutout, clamp=True)

    comb_strand_pos = tag(_snode(nt, "ShaderNodeCombineXYZ", "StrandCoord"))
    nt.links.new(pmath("MULTIPLY", rx, 260.0), comb_strand_pos.inputs["X"])
    nt.links.new(pmath("MULTIPLY", ry, 80.0), comb_strand_pos.inputs["Y"])
    nt.links.new(pmath("MULTIPLY", rz, 55.0), comb_strand_pos.inputs["Z"])

    strand_noise = tag(_snode(nt, "ShaderNodeTexNoise", "BeardStrands"))
    strand_noise.inputs["Scale"].default_value = 3.2
    strand_noise.inputs["Detail"].default_value = 6.0
    strand_noise.inputs["Roughness"].default_value = 0.65
    nt.links.new(comb_strand_pos.outputs["Vector"], strand_noise.inputs["Vector"])

    beard_ramp = tag(_snode(nt, "ShaderNodeValToRGB", "BeardColorRamp"))
    beard_ramp.color_ramp.elements[0].position = 0.30
    beard_ramp.color_ramp.elements[0].color = (0.015, 0.008, 0.0045, 1.0)
    beard_ramp.color_ramp.elements[1].position = 0.72
    beard_ramp.color_ramp.elements[1].color = (0.044, 0.024, 0.013, 1.0)
    nt.links.new(strand_noise.outputs["Fac"], beard_ramp.inputs["Fac"])

    beard_opacity = pmath("MULTIPLY", facial_hair_mask, 0.92, clamp=True)

    mix_beard = tag(_snode(nt, "ShaderNodeMix", "MixBeard"))
    mix_beard.data_type = "RGBA"
    mix_beard.blend_type = "MIX"
    nt.links.new(beard_opacity, mix_beard.inputs[0])
    nt.links.new(after_head_hair, mix_beard.inputs[6])
    nt.links.new(beard_ramp.outputs["Color"], mix_beard.inputs[7])

    nt.links.new(mix_beard.outputs[2], bsdf.inputs["Base Color"])

    matte_mask = pmath("MAXIMUM", green_mask, pmath("MAXIMUM", facial_hair_mask, hair_recolor_mask), clamp=True)
    if bsdf.inputs["Roughness"].is_linked:
        orig_rough = bsdf.inputs["Roughness"].links[0].from_socket
        target_rough = pmath("MAXIMUM", orig_rough, pmath("MULTIPLY", matte_mask, 0.80), clamp=True)
        nt.links.new(target_rough, bsdf.inputs["Roughness"])
    else:
        bsdf.inputs["Roughness"].default_value = 0.78


def polish_character_and_lighting() -> None:
    """Scale character UP to adult stature with lap tucked cleanly beneath the desk, plus soft face catchlight."""
    rig = bpy.data.objects.get("Chris_Rig")
    if rig:
        # Scale up to adult stature (1.80, 1.80, 1.86) at loc.z = -0.138 so zero khaki pants peek above the desk,
        # while full sweater chest, white collar, and shoulders rise prominently above the tabletop!
        rig.scale = (1.80, 1.80, 1.86)
        rig.location = (-0.10, 2.15, -0.138)

    chair_back = bpy.data.objects.get("Concept_Chair_Back")
    if chair_back:
        chair_back.location.z = 0.94

    bpy.context.view_layer.update()

    body = bpy.data.objects.get("Chris_Rigged_Body")
    if body and body.type == "MESH":
        for poly in body.data.polygons:
            poly.use_smooth = True
        body.data.update()

    old_light = bpy.data.objects.get("Chris_Face_Catchlight")
    if old_light:
        bpy.data.objects.remove(old_light, do_unlink=True)

    light_data = bpy.data.lights.new(name="Chris_Face_Catchlight", type="AREA")
    light_data.energy = 18.0
    light_data.size = 0.95
    light_data.color = (1.0, 0.96, 0.90)
    light_obj = bpy.data.objects.new(name="Chris_Face_Catchlight", object_data=light_data)
    bpy.context.collection.objects.link(light_obj)
    light_obj.location = (-0.10, -0.35, 1.58)
    direction = Vector((-0.10, 1.96, 1.34)) - light_obj.location
    light_obj.rotation_euler = direction.to_track_quat("-Z", "Y").to_euler()


def _clear_old_tradition_props() -> None:
    prefixes = (
        "Dovi_Glasses",
        "Dovi_Kippah",
        "Moe_Kufi",
        "Presenter_Beard",
        "Dovi_StarOfDavid",
        "Moe_Crescent",
        "Moe_Star",
    )
    for obj in list(bpy.data.objects):
        if obj.name.startswith(prefixes):
            bpy.data.objects.remove(obj, do_unlink=True)


def _add_star_of_david(gold_mat) -> None:
    """Place a clean gold Star of David wall emblem centered above Dovi."""
    for idx, rot_y in enumerate((0.0, math.radians(180))):
        bpy.ops.mesh.primitive_cylinder_add(
            vertices=3,
            radius=0.22,
            depth=0.04,
            location=(-0.10, 2.84, 2.36),
            rotation=(math.radians(90), rot_y, 0),
        )
        tri = bpy.context.object
        tri.name = f"Dovi_StarOfDavid_{idx}"
        tri.data.materials.append(gold_mat)


def _add_crescent_and_star(gold_mat) -> None:
    """Build a sculpted 3D gold Crescent Moon + 5-pointed Star wall emblem centered above Moe."""
    mesh = bpy.data.meshes.new("Moe_Crescent_Mesh")
    bm = bmesh.new()

    steps = 44
    outer_r = 0.21
    inner_r = 0.165
    inner_offset_x = 0.072
    half_depth = 0.022
    max_t = math.radians(126)

    outer_front, outer_back, inner_front, inner_back = [], [], [], []
    for i in range(steps + 1):
        u = -1.0 + 2.0 * (i / steps)
        theta = math.pi + u * max_t
        ox = outer_r * math.cos(theta)
        oz = outer_r * math.sin(theta)
        blend = 1.0 - (u * u) ** 2
        ix_raw = inner_offset_x + inner_r * math.cos(theta)
        iz_raw = inner_r * math.sin(theta)
        ix = ox + (ix_raw - ox) * blend
        iz = oz + (iz_raw - oz) * blend

        outer_front.append(bm.verts.new((ox, -half_depth, oz)))
        outer_back.append(bm.verts.new((ox, half_depth, oz)))
        inner_front.append(bm.verts.new((ix, -half_depth, iz)))
        inner_back.append(bm.verts.new((ix, half_depth, iz)))

    for i in range(steps):
        if i == 0:
            bm.faces.new((outer_front[0], outer_front[1], inner_front[1]))
            bm.faces.new((outer_back[0], inner_back[1], outer_back[1]))
        elif i == steps - 1:
            bm.faces.new((outer_front[i], outer_front[i + 1], inner_front[i]))
            bm.faces.new((outer_back[i], inner_back[i], outer_back[i + 1]))
        else:
            bm.faces.new((outer_front[i], outer_front[i + 1], inner_front[i + 1], inner_front[i]))
            bm.faces.new((outer_back[i], inner_back[i], inner_back[i + 1], outer_back[i + 1]))

        bm.faces.new((outer_front[i], outer_back[i], outer_back[i + 1], outer_front[i + 1]))
        bm.faces.new((inner_front[i], inner_front[i + 1], inner_back[i + 1], inner_back[i]))

    bmesh.ops.recalc_face_normals(bm, faces=bm.faces)
    bm.to_mesh(mesh)
    bm.free()

    crescent = bpy.data.objects.new("Moe_Crescent", mesh)
    bpy.context.collection.objects.link(crescent)
    crescent.location = (-0.12, 2.84, 2.36)
    crescent.data.materials.append(gold_mat)

    # 5-pointed gold star nestled cleanly inside the crescent opening
    star_mesh = bpy.data.meshes.new("Moe_Star_Mesh")
    sbm = bmesh.new()
    r_out, r_in, sd = 0.062, 0.026, 0.020
    cf = sbm.verts.new((0.0, -sd, 0.0))
    cb = sbm.verts.new((0.0, sd, 0.0))
    ring_f, ring_b = [], []
    for k in range(10):
        ang = math.pi / 2.0 + k * (math.pi / 5.0)
        rad = r_out if k % 2 == 0 else r_in
        sx, sz = rad * math.cos(ang), rad * math.sin(ang)
        ring_f.append(sbm.verts.new((sx, -sd, sz)))
        ring_b.append(sbm.verts.new((sx, sd, sz)))
    for k in range(10):
        nk = (k + 1) % 10
        sbm.faces.new((cf, ring_f[nk], ring_f[k]))
        sbm.faces.new((cb, ring_b[k], ring_b[nk]))
        sbm.faces.new((ring_f[k], ring_f[nk], ring_b[nk], ring_b[k]))
    bmesh.ops.recalc_face_normals(sbm, faces=sbm.faces)
    sbm.to_mesh(star_mesh)
    sbm.free()

    star_obj = bpy.data.objects.new("Moe_Star", star_mesh)
    bpy.context.collection.objects.link(star_obj)
    star_obj.location = (-0.03, 2.84, 2.38)
    star_obj.data.materials.append(gold_mat)


def configure_tradition_set(tradition: str) -> None:
    """Adapt the study room palette, wall emblem, single open sacred book, and presenter for each tradition."""
    _clear_old_tradition_props()
    apply_presenter_appearance(tradition)

    # Keep a single clean open sacred book on the desk (never stack two books side-by-side)
    for obj in bpy.data.objects:
        if "cross" in obj.name.lower():
            obj.hide_render = (tradition != "bible")
            obj.hide_viewport = (tradition != "bible")
        elif obj.name.startswith("DB_Torah_"):
            obj.hide_render = True
            obj.hide_viewport = True

    gold_mat = _make_mat("Tradition_Emblem_Gold", (0.85, 0.68, 0.30), roughness=0.28, metallic=0.80)

    if tradition == "bible":
        _set_existing_mat_color("DB_Mat_Forest_Green", (0.028, 0.115, 0.060))
        _set_existing_mat_color("DB_Mat_Verse_Screen", (0.055, 0.075, 0.095))
        _set_existing_mat_color("DB_Mat_Screen_Frame", (0.035, 0.035, 0.035))
        _set_existing_mat_color("DB_V19_Bible_Navy_Leather", (0.025, 0.052, 0.100))
    elif tradition == "torah":
        # Warm slate-blue study wall + antique gold frame + chestnut leather open Tanakh
        _set_existing_mat_color("DB_Mat_Forest_Green", (0.036, 0.076, 0.135))
        _set_existing_mat_color("DB_Mat_Verse_Screen", (0.028, 0.048, 0.088))
        _set_existing_mat_color("DB_Mat_Screen_Frame", (0.34, 0.25, 0.10))
        _set_existing_mat_color("DB_V19_Bible_Navy_Leather", (0.12, 0.052, 0.020))
        _add_star_of_david(gold_mat)
    elif tradition == "quran":
        # Deep jade-emerald study wall + warm brass frame + emerald leather open Quran + Crescent & Star
        _set_existing_mat_color("DB_Mat_Forest_Green", (0.020, 0.092, 0.082))
        _set_existing_mat_color("DB_Mat_Verse_Screen", (0.022, 0.062, 0.058))
        _set_existing_mat_color("DB_Mat_Screen_Frame", (0.36, 0.27, 0.11))
        _set_existing_mat_color("DB_V19_Bible_Navy_Leather", (0.016, 0.085, 0.046))
        _add_crescent_and_star(gold_mat)


def separate_lamp_from_mug() -> None:
    """Move the desk lamp to the back-left corner of the desk so it never overlaps the coffee mug."""
    lamp_targets = {
        "Concept_Lamp_Base": (-1.00, 1.52),
        "Concept_Lamp_Arm": (-1.00, 1.52),
        "Concept_Lamp_Bulb": (-0.90, 1.52),
        "Concept_Lamp_Shade": (-0.90, 1.52),
    }
    for name, (tx, ty) in lamp_targets.items():
        obj = bpy.data.objects.get(name)
        if obj:
            obj.location.x = tx
            obj.location.y = ty


def set_text(name: str, value: str, font=None) -> None:
    obj = bpy.data.objects.get(name)
    if obj and obj.type == "FONT":
        if font is not None:
            obj.data.font = font
        obj.data.body = value


def configure_verse_board(tradition: str, reference: str, passage: str) -> None:
    """Set tradition board header, reference, and Unicode/RTL-shaped passage text."""
    font_reg = _load_unicode_font(bold=False)
    font_bold = _load_unicode_font(bold=True) or font_reg

    headers = {
        "bible": "TODAY’S VERSE",
        "torah": "TODAY’S PASSAGE",
        "quran": "TODAY’S AYAH",
    }
    set_text("DB_Study_Verse_Title", headers.get(tradition, "TODAY’S VERSE"), font=font_bold)

    formatted_ref, _ = format_board_text(reference, wrap_width=0, uppercase_ltr=True)
    set_text("DB_Study_Verse_Reference", formatted_ref, font=font_bold)

    # Also update small printed header on the open desk book if ASCII/Latin
    if not _has_rtl(reference):
        set_text("DB_Bible_Isaiah_Reference", reference.upper())
    else:
        set_text("DB_Bible_Isaiah_Reference", "")

    if passage:
        wrapped, is_rtl = format_board_text(passage, wrap_width=34 if _has_rtl(passage) else 36)
        set_text("DB_Study_Verse_Passage", wrapped, font=font_reg)
        passage_obj = bpy.data.objects.get("DB_Study_Verse_Passage")
        if passage_obj and passage_obj.type == "FONT":
            lines = wrapped.count("\n") + 1
            base_size = 0.112 if is_rtl else 0.100
            if lines > 3:
                passage_obj.data.size = max(0.068, base_size * (3.3 / lines))
            else:
                passage_obj.data.size = base_size


def configure_chris_mouth_and_lipsync(audio_path: str, fps: int) -> int:
    scene = bpy.context.scene
    scene.frame_set(1)
    bpy.context.view_layer.update()

    rig = bpy.data.objects["Chris_Rig"]
    body = bpy.data.objects["Chris_Rigged_Body"]

    sk = body.data.shape_keys
    if sk:
        if sk.animation_data:
            sk.animation_data_clear()
        basis = sk.key_blocks["Basis"]
        for kb in sk.key_blocks:
            if kb.name != "Basis":
                for i in range(len(basis.data)):
                    kb.data[i].co = basis.data[i].co.copy()
                kb.value = 0.0

    deps = bpy.context.evaluated_depsgraph_get()
    eval_body = body.evaluated_get(deps)
    eval_mesh = eval_body.to_mesh()
    if len(eval_mesh.vertices) > MOUTH_CENTER_VERTEX_INDEX:
        lip_world = eval_body.matrix_world @ eval_mesh.vertices[MOUTH_CENTER_VERTEX_INDEX].co
    else:
        lip_world = Vector((-0.1015, 1.9719, 1.2880))
    eval_body.to_mesh_clear()

    scale_ratio = rig.scale.x / BASE_RIG_SCALE

    old_mouth = bpy.data.objects.get("Chris_Speaking_Mouth")
    if old_mouth:
        bpy.data.objects.remove(old_mouth, do_unlink=True)

    mat = bpy.data.materials.get("Chris_Speaking_Mouth_Interior") or bpy.data.materials.new("Chris_Speaking_Mouth_Interior")
    mat.use_nodes = True
    nt = mat.node_tree
    nt.nodes.clear()
    out_node = nt.nodes.new("ShaderNodeOutputMaterial")
    bsdf = nt.nodes.new("ShaderNodeBsdfPrincipled")
    bsdf.inputs["Roughness"].default_value = 0.95
    if "Specular IOR Level" in bsdf.inputs:
        bsdf.inputs["Specular IOR Level"].default_value = 0.02
    elif "Specular" in bsdf.inputs:
        bsdf.inputs["Specular"].default_value = 0.02

    tex_coord = nt.nodes.new("ShaderNodeTexCoord")
    sep_xyz = nt.nodes.new("ShaderNodeSeparateXYZ")
    ramp = nt.nodes.new("ShaderNodeValToRGB")
    ramp.color_ramp.interpolation = "CONSTANT"
    ramp.color_ramp.elements[0].position = 0.0
    ramp.color_ramp.elements[0].color = (0.36, 0.075, 0.075, 1.0)
    ramp.color_ramp.elements[1].position = 0.30
    ramp.color_ramp.elements[1].color = (0.020, 0.003, 0.004, 1.0)
    el_teeth = ramp.color_ramp.elements.new(0.74)
    el_teeth.color = (0.92, 0.89, 0.83, 1.0)

    nt.links.new(tex_coord.outputs["Generated"], sep_xyz.inputs["Vector"])
    nt.links.new(sep_xyz.outputs["Z"], ramp.inputs["Fac"])
    nt.links.new(ramp.outputs["Color"], bsdf.inputs["Base Color"])
    nt.links.new(bsdf.outputs["BSDF"], out_node.inputs["Surface"])

    bpy.ops.mesh.primitive_uv_sphere_add(segments=36, ring_count=18, radius=1.0, location=(0, 0, 0))
    mouth = bpy.context.object
    mouth.name = "Chris_Speaking_Mouth"

    for v in mouth.data.vertices:
        x, y, z = v.co.x, v.co.y, v.co.z
        z = z * 0.35 if z > 0 else z * 1.35
        smile_lift = (x * x) * 0.32
        face_wrap = (x * x) * 0.28
        v.co.x = x * 0.033 * scale_ratio
        v.co.y = (y * 0.0055 + face_wrap * 0.009) * scale_ratio
        v.co.z = (z + smile_lift) * 0.010 * scale_ratio

    mouth.data.update()
    bpy.ops.object.shade_smooth()
    mouth.data.materials.append(mat)
    mouth.location = (lip_world.x, lip_world.y - 0.0085 * scale_ratio, lip_world.z + 0.0018 * scale_ratio)
    bpy.context.view_layer.update()

    con = mouth.constraints.new(type="CHILD_OF")
    con.target = rig
    con.subtarget = "mixamorig:Head"
    hb = rig.pose.bones["mixamorig:Head"]
    con.inverse_matrix = (rig.matrix_world @ hb.matrix).inverted()

    temp_pcm = os.path.join(tempfile.gettempdir(), "chris_narration_16k.raw")
    subprocess.run(
        ["ffmpeg", "-y", "-i", audio_path, "-f", "s16le", "-ac", "1", "-ar", "16000", temp_pcm],
        check=True,
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
    )
    with open(temp_pcm, "rb") as f:
        raw_bytes = f.read()
    if os.path.exists(temp_pcm):
        os.remove(temp_pcm)

    samples = struct.unpack(f"<{len(raw_bytes)//2}h", raw_bytes)
    spf = int(16000 / fps)
    total_frames = max(1, int(math.ceil(len(samples) / spf)))

    energies = []
    for i in range(total_frames):
        chunk = samples[i * spf : min(len(samples), (i + 1) * spf)]
        rms = math.sqrt(sum(s * s for s in chunk) / len(chunk)) if chunk else 0.0
        energies.append(rms)

    max_e = max(energies) if energies and max(energies) > 0 else 1.0
    norm = [e / max_e for e in energies]

    shapes = [
        (1.08, 1.40),
        (0.68, 1.25),
        (1.16, 0.90),
        (0.95, 1.35),
    ]

    silence_thresh = 0.075
    syllable_idx = 0
    was_silent = True

    for f in range(1, total_frames + 1):
        val = norm[f - 1]
        if val < silence_thresh:
            was_silent = True
            mouth.scale = (0.01, 0.01, 0.01)
        else:
            if was_silent:
                syllable_idx += 1
                was_silent = False
            strength = min(1.0, (val - silence_thresh) / (0.45 - silence_thresh))
            phase = (f + syllable_idx) % 3
            if phase == 0:
                mouth.scale = (0.82, 0.85, round(0.22 + 0.25 * strength, 3))
            else:
                sx, sz = shapes[(syllable_idx + f // 2) % len(shapes)]
                mouth.scale = (
                    round(0.85 + (sx - 0.85) * strength, 3),
                    1.0,
                    round(max(0.55, sz * (0.65 + 0.35 * strength)), 3),
                )

        mouth.keyframe_insert(data_path="scale", frame=f)

    return total_frames


def configure_wide_camera(scene) -> None:
    wide_cam = bpy.data.objects.get("Chris_Morning_Wide_Camera")
    if wide_cam:
        wide_cam.location = (0.58, -4.35, 1.69)
        wide_target = Vector((0.62, 2.35, 1.57))
        wide_cam.rotation_euler = (wide_target - wide_cam.location).to_track_quat("-Z", "Y").to_euler()
        wide_cam.data.lens = 42.0
        scene.camera = wide_cam


def main():
    args = parse_args()
    if not os.path.isfile(args.audio):
        raise RuntimeError(f"Narration audio not found: {args.audio}")

    scene = bpy.context.scene
    if hasattr(scene, "eevee") and hasattr(scene.eevee, "taa_render_samples"):
        scene.eevee.taa_render_samples = 16
    scene.render.fps = args.fps
    scene.render.resolution_x = args.width
    scene.render.resolution_y = args.height
    scene.render.resolution_percentage = 100

    configure_wide_camera(scene)
    polish_character_and_lighting()
    configure_tradition_set(args.tradition)
    separate_lamp_from_mug()
    configure_verse_board(args.tradition, args.reference, args.passage)

    for action in bpy.data.actions:
        if action.name == "Chris_Seated_Talking_6s":
            action.use_cyclic = True

    total_frames = configure_chris_mouth_and_lipsync(args.audio, args.fps)

    if not scene.sequence_editor:
        scene.sequence_editor_create()
    se = scene.sequence_editor
    for s in list(se.strips_all):
        se.strips.remove(s)
    se.strips.new_sound(name="chris_narration", filepath=args.audio, channel=1, frame_start=1)

    scene.frame_start = 1
    scene.frame_end = total_frames

    frames_dir = tempfile.mkdtemp(prefix="chris_frames_")
    scene.render.image_settings.file_format = "PNG"
    scene.render.image_settings.color_mode = "RGB"
    scene.render.filepath = os.path.join(frames_dir, "frame_")

    try:
        bpy.ops.render.render(animation=True)
        os.makedirs(os.path.dirname(os.path.abspath(args.output)), exist_ok=True)
        ffmpeg_cmd = [
            "ffmpeg", "-y",
            "-framerate", str(args.fps),
            "-i", os.path.join(frames_dir, "frame_%04d.png"),
            "-i", args.audio,
            "-c:v", "libx264",
            "-r", str(args.fps),
            "-pix_fmt", "yuv420p",
            "-c:a", "aac",
            "-b:a", "192k",
            "-shortest",
            "-movflags", "+faststart",
            args.output,
        ]
        subprocess.run(ffmpeg_cmd, check=True)
    finally:
        shutil.rmtree(frames_dir, ignore_errors=True)


if __name__ == "__main__":
    main()
