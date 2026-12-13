import argparse
import math
import os
import shutil
import struct
import subprocess
import sys
import tempfile
import textwrap
import bpy
from mathutils import Vector


def parse_args():
    values = sys.argv[sys.argv.index("--") + 1:] if "--" in sys.argv else []
    parser = argparse.ArgumentParser(description="Render Chris presenting the Daily Breath Bible verse in Blender 5.2.")
    parser.add_argument("--audio", required=True)
    parser.add_argument("--output", required=True)
    parser.add_argument("--reference", required=True)
    parser.add_argument("--passage", default="")
    parser.add_argument("--fps", type=int, default=12)
    parser.add_argument("--width", type=int, default=960)
    parser.add_argument("--height", type=int, default=540)
    return parser.parse_args(values)


def separate_lamp_from_mug() -> None:
    """Move the desk lamp to the back-left corner of the desk so it never overlaps the coffee mug."""
    lamp_names = (
        "Concept_Lamp_Base",
        "Concept_Lamp_Arm",
        "Concept_Lamp_Bulb",
        "Concept_Lamp_Shade",
    )
    for name in lamp_names:
        obj = bpy.data.objects.get(name)
        if obj:
            obj.location.x -= 0.28
            obj.location.y += 0.24


def set_text(name: str, value: str) -> None:
    obj = bpy.data.objects.get(name)
    if obj and obj.type == "FONT":
        obj.data.body = value


def configure_chris_mouth_and_lipsync(audio_path: str, fps: int) -> int:
    scene = bpy.context.scene
    scene.frame_set(1)

    rig = bpy.data.objects["Chris_Rig"]
    body = bpy.data.objects["Chris_Rigged_Body"]

    # 1. Reset ALL shape keys on Chris_Rigged_Body to Basis (0.0) so the skin/face NEVER distorts or pinches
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

    # 2. Build sculpted Chris_Speaking_Mouth placed cleanly in front of lip skin (Y=1.9635, Z=1.1420)
    old_mouth = bpy.data.objects.get("Chris_Speaking_Mouth")
    if old_mouth:
        bpy.data.objects.remove(old_mouth, do_unlink=True)

    mat = bpy.data.materials.get("Chris_Speaking_Mouth_Interior") or bpy.data.materials.new("Chris_Speaking_Mouth_Interior")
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
    # Bottom: warm rose tongue
    ramp.color_ramp.elements[0].position = 0.0
    ramp.color_ramp.elements[0].color = (0.36, 0.075, 0.075, 1.0)
    # Middle: deep dark mouth cavity
    ramp.color_ramp.elements[1].position = 0.30
    ramp.color_ramp.elements[1].color = (0.020, 0.003, 0.004, 1.0)
    # Top: bright upper teeth strip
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
        # D-shape mouth opening: gentle upper arch, rounded lower lip drop
        z = z * 0.35 if z > 0 else z * 1.35
        smile_lift = (x * x) * 0.32
        face_wrap = (x * x) * 0.28
        v.co.x = x * 0.033
        v.co.y = y * 0.0055 + face_wrap * 0.009
        v.co.z = (z + smile_lift) * 0.010

    mouth.data.update()
    bpy.ops.object.shade_smooth()
    mouth.data.materials.append(mat)
    # Y=1.9635 sits 8mm in front of the lip skin (Y=1.972) so it is NEVER occluded by the face mesh
    mouth.location = (-0.1015, 1.9635, 1.1420)

    con = mouth.constraints.new(type="CHILD_OF")
    con.target = rig
    con.subtarget = "mixamorig:Head"
    hb = rig.pose.bones["mixamorig:Head"]
    con.inverse_matrix = (rig.matrix_world @ hb.matrix).inverted()

    # 3. Extract 16kHz PCM from audio and keyframe crisp open/close syllable articulation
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

    # Distinct syllable viseme shapes (width X, height Z)
    shapes = [
        (1.08, 1.40),  # Wide open 'AA'
        (0.68, 1.25),  # Rounded 'OH'
        (1.16, 0.90),  # Spread 'EE'
        (0.95, 1.35),  # Open 'AH'
    ]

    silence_thresh = 0.075
    syllable_idx = 0
    was_silent = True

    for f in range(1, total_frames + 1):
        val = norm[f - 1]
        if val < silence_thresh:
            was_silent = True
            # Completely hide mouth inside head during pauses so natural painted smile shows
            mouth.scale = (0.01, 0.01, 0.01)
        else:
            if was_silent:
                syllable_idx += 1
                was_silent = False
            strength = min(1.0, (val - silence_thresh) / (0.45 - silence_thresh))
            # Alternate between open vowel peaks and consonant closures every 2-3 frames for crisp lip movement
            phase = (f + syllable_idx) % 3
            if phase == 0:
                # Consonant dip / partial lip closure between syllables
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

    # Frame both Chris at his desk and the Scripture Verse Board on the right
    wide_cam = bpy.data.objects.get("Chris_Morning_Wide_Camera")
    if wide_cam:
        wide_cam.location = (0.58, -4.35, 1.68)
        wide_target = Vector((0.62, 2.35, 1.56))
        wide_cam.rotation_euler = (wide_target - wide_cam.location).to_track_quat("-Z", "Y").to_euler()
        wide_cam.data.lens = 42.0
        scene.camera = wide_cam

    separate_lamp_from_mug()
    set_text("DB_Study_Verse_Title", "TODAY’S VERSE")
    set_text("DB_Study_Verse_Reference", args.reference.upper())
    if args.passage:
        wrapped = textwrap.fill(args.passage.strip(), width=38)
        set_text("DB_Study_Verse_Passage", wrapped)
        passage_obj = bpy.data.objects.get("DB_Study_Verse_Passage")
        if passage_obj and passage_obj.type == "FONT":
            lines = wrapped.count("\n") + 1
            if lines > 4:
                passage_obj.data.size = max(0.055, 0.075 * (4.0 / lines))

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
        # CRITICAL: -framerate MUST precede -i frame_%04d.png so image2 demuxer reads at 12 fps instead of 25 fps!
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
            args.output,
        ]
        subprocess.run(ffmpeg_cmd, check=True)
    finally:
        shutil.rmtree(frames_dir, ignore_errors=True)


if __name__ == "__main__":
    main()
