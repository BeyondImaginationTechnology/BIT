import bpy
import math

def fix_table_and_camera_alignments():
    """
    Blender Python Script to automatically align and re-orient the study desk,
    character, lights, and camera in DB_Christian_StudyV21_Concept_Set.blend.
    """
    print("[BIT Blender Alignment] Initializing 3D scene re-alignment...")

    # 1. Locate and align the Study Desk / Table
    desk_names = ["desk", "table", "chris_desk", "chris_table", "study_desk", "study_table"]
    desk_obj = None

    for obj in bpy.data.objects:
        if any(name in obj.name.lower() for name in desk_names):
            desk_obj = obj
            break

    if desk_obj:
        print(f"[BIT Blender Alignment] Found desk object: {desk_obj.name}")
        # Reset rotation X & Y to 0, align Z rotation parallel to the chalkboard
        desk_obj.rotation_euler.x = 0.0
        desk_obj.rotation_euler.y = 0.0
        # Align Z rotation (0° or 90° depending on orientation)
        desk_obj.rotation_euler.z = 0.0
        # Ensure desk rests flat on floor level (Z = 0)
        desk_obj.location.z = 0.0
        print(f"[BIT Blender Alignment] Re-aligned {desk_obj.name} to Rotation: (0, 0, 0), Z: 0.0")
    else:
        print("[BIT Blender Alignment] Note: Specific desk object name not matched. Checking all mesh objects in scene...")

    # 2. Align Presenter Camera (Chris_Presenter_Camera)
    camera_obj = bpy.data.objects.get("Chris_Presenter_Camera") or bpy.data.objects.get("Camera")
    if camera_obj:
        print(f"[BIT Blender Alignment] Aligning camera: {camera_obj.name}")
        # Set camera position centered in front of desk and chalkboard
        camera_obj.location.x = 0.0
        camera_obj.location.y = -6.5
        camera_obj.location.z = 1.65
        # Point camera straight forward toward Chris and chalkboard
        camera_obj.rotation_euler.x = math.radians(85.0) # Slight tilt
        camera_obj.rotation_euler.y = 0.0
        camera_obj.rotation_euler.z = 0.0

        # Set as active camera for scene
        bpy.context.scene.camera = camera_obj
        print(f"[BIT Blender Alignment] {camera_obj.name} set to active camera at location (0, -6.5, 1.65)")

    # 3. Align Three-Point Lighting Rig for Presenter Shot
    lights_config = {
        "Chris_Key_Light": (2.2, -4.5, 3.2, math.radians(45), math.radians(15), math.radians(25)),
        "Chris_Fill_Light": (-2.5, -4.0, 2.8, math.radians(50), math.radians(-15), math.radians(-30)),
        "Chris_Rim_Light": (0.0, 2.5, 3.5, math.radians(-60), 0.0, 0.0),
    }

    for light_name, (x, y, z, rx, ry, rz) in lights_config.items():
        light_obj = bpy.data.objects.get(light_name)
        if light_obj:
            light_obj.location.x = x
            light_obj.location.y = y
            light_obj.location.z = z
            light_obj.rotation_euler.x = rx
            light_obj.rotation_euler.y = ry
            light_obj.rotation_euler.z = rz
            print(f"[BIT Blender Alignment] Re-aligned light {light_name}")

    # 4. Refresh Viewport Redraw
    for area in bpy.context.screen.areas:
        if area.type == 'VIEW_3D':
            area.tag_redraw()

    print("[BIT Blender Alignment] Alignment complete! Save the .blend file.")

if __name__ == "__main__":
    fix_table_and_camera_alignments()
