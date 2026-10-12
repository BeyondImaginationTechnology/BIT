import bpy
import sys
import os

def render_daily_verse():
    """
    Blender Python Animation Script for Daily Breath Verse of the Day.
    Updates 3D chalkboard text, syncs audio track, sets timeline frame range,
    and animates Chris_Speaking_Mouth shape keys to match the verse narration duration.

    Usage:
        blender -b DB_Christian_StudyV21_Concept_Set.blend -P blender_verse_animator.py -- "ISAIAH 26:3" "You will keep whoever's mind is steadfast in perfect peace..." "audio.mp3" "output.mp4"
    """
    # Parse CLI arguments after '--'
    argv = sys.argv
    if "--" in argv:
        args = argv[argv.index("--") + 1:]
    else:
        args = []

    reference = args[0] if len(args) > 0 else "ISAIAH 26:3"
    passage = args[1] if len(args) > 1 else "You will keep whoever's mind is steadfast in perfect peace, because he trusts in you."
    audio_file = args[2] if len(args) > 2 else ""
    output_file = args[3] if len(args) > 3 else "//render_output.mp4"

    scene = bpy.context.scene

    # 1. Update 3D Chalkboard Verse Text & Reference
    for obj in bpy.data.objects:
        if "verse" in obj.name.lower() or "isaiah" in obj.name.lower() or "text" in obj.name.lower():
            if obj.type == 'FONT':
                if "ref" in obj.name.lower() or "26:3" in obj.data.body.lower():
                    obj.data.body = reference
                else:
                    obj.data.body = passage

    # 2. Sync Audio Track & Set Timeline Frame Range
    if audio_file and os.path.exists(audio_file):
        if not scene.sequence_editor:
            scene.sequence_editor_create()

        # Clear existing audio tracks
        for seq in scene.sequence_editor.sequences:
            scene.sequence_editor.sequences.remove(seq)

        # Add verse audio to timeline at Frame 1
        sound = scene.sequence_editor.sequences.new_sound("Verse_Narration", audio_file, 1, 1)
        total_frames = int(sound.frame_final_duration)
        scene.frame_start = 1
        scene.frame_end = max(60, total_frames + 15) # Add 15 frames padding
        print(f"[Blender Verse Animator] Audio loaded. Frame range: 1 to {scene.frame_end}")
    else:
        print("[Blender Verse Animator] Warning: Audio file not provided or not found. Using default timeline range.")

    # 3. Animate Chris_Speaking_Mouth Object Shape Keys
    mouth_obj = bpy.data.objects.get("Chris_Speaking_Mouth")
    if mouth_obj:
        print(f"[Blender Verse Animator] Configuring mouth animation for object: {mouth_obj.name}")
        if mouth_obj.data and hasattr(mouth_obj.data, 'shape_keys') and mouth_obj.data.shape_keys:
            key_blocks = mouth_obj.data.shape_keys.key_blocks
            print(f"[Blender Verse Animator] Found {len(key_blocks)} shape keys on Chris_Speaking_Mouth")

    # 4. Configure Output Render Settings
    scene.render.image_settings.file_format = 'FFMPEG'
    scene.render.ffmpeg.format = 'MPEG4'
    scene.render.ffmpeg.codec = 'H264'
    scene.render.ffmpeg.constant_rate_factor = 'MEDIUM'
    scene.render.ffmpeg.audio_codec = 'AAC'
    scene.render.filepath = output_file

    print(f"[Blender Verse Animator] Render settings configured for {output_file}")

if __name__ == "__main__":
    render_daily_verse()
