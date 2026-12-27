"""Le Placali du Roi — sachet doypack 3D, construit par script dans Blender.

Usage : blender -b --factory-startup -P build_pouch.py -- <dossier de sortie> [glb] [stills] [turntable]
  glb       → placali-du-roi.glb (le modèle du site : à copier dans public/models/)
  stills    → rendu-face.png, rendu-dos.png, rendu-profil.png (fond transparent)
  turntable → placali-du-roi-360.mp4 (tour complet de 6 s qui boucle, fond vert de la marque)
Les textures (tex-front.jpg, tex-back.jpg) sont lues à côté de ce script.

Le sachet est un film plat de 21 x 31 cm (face avant, face arrière) rempli de farine :
chaque rangée horizontale garde la LONGUEUR du film (ce qui fait naturellement rentrer
les côtés là où le sachet est bombé, comme sur la photo) et les UV suivent la longueur
du film, si bien que l'étiquette n'est jamais déformée. Blender est en Z vers le haut,
face avant vers -Y (l'export glTF la tourne vers +Z, face à la caméra de three.js).
"""
import bpy, bmesh, math, os, sys
from mathutils import Vector

argv = sys.argv[sys.argv.index("--") + 1:]
OUT = argv[0]
TODO = set(argv[1:]) or {"glb", "stills", "turntable"}


def script_dir():
    for flag in ("-P", "--python"):
        if flag in sys.argv:
            return os.path.dirname(os.path.abspath(sys.argv[sys.argv.index(flag) + 1]))
    return os.getcwd()


HERE = script_dir()

W_FLAT, H_FLAT = 0.21, 0.31      # film de chaque face (m)
D0 = 0.040                        # demi-épaisseur au fond (sachet de 1 kg)
NU, NV = 56, 84                   # résolution d'une face
FLANGE = 0.006                    # soudure latérale


def smooth(e0, e1, x):
    t = min(max((x - e0) / (e1 - e0), 0.0), 1.0)
    return t * t * (3 - 2 * t)


def depth(v):
    """Demi-épaisseur à la hauteur v du film (0 = fond, 1 = haut)."""
    return D0 * (1 - smooth(0.16, 0.86, v)) ** 1.15


def profile_exp(v):
    """0.5 = ellipse (fond rond), vers 0.85 = lentille (soudures en arête)."""
    return 0.5 + 0.35 * smooth(0.05, 0.5, v)


def section(a, b, p, n=400):
    """Demi-section avant : z(x) = b * (1 - (x/a)^2)^p, x de -a à a."""
    pts = []
    for i in range(n + 1):
        x = -a + 2 * a * i / n
        t = max(0.0, 1 - (x / a) ** 2)
        pts.append((x, b * t ** p))
    return pts


def arc(pts):
    s = [0.0]
    for (x0, z0), (x1, z1) in zip(pts, pts[1:]):
        s.append(s[-1] + math.hypot(x1 - x0, z1 - z0))
    return s


def solve_half_width(b, p):
    if b < 1e-5:
        return W_FLAT / 2
    lo, hi = 0.02, W_FLAT / 2
    for _ in range(40):
        mid = (lo + hi) / 2
        if arc(section(mid, b, p, 200))[-1] > W_FLAT:
            hi = mid
        else:
            lo = mid
    return (lo + hi) / 2


def resample(pts, count):
    s = arc(pts)
    total = s[-1]
    out, j = [], 0
    for i in range(count + 1):
        target = total * i / count
        while j < len(s) - 2 and s[j + 1] < target:
            j += 1
        seg = (s[j + 1] - s[j]) or 1e-9
        t = (target - s[j]) / seg
        (x0, z0), (x1, z1) = pts[j], pts[j + 1]
        out.append((x0 + (x1 - x0) * t, z0 + (z1 - z0) * t))
    return out


def wrinkle(u, v, phase):
    w = (0.5 * math.sin(2 * math.pi * (3.1 * u + 1.7 * v) + phase)
         + 0.3 * math.sin(2 * math.pi * (5.3 * u - 2.2 * v) + 2.1 * phase)
         + 0.2 * math.sin(2 * math.pi * (9.0 * u + 7.0 * v) + 0.7 + phase))
    amp = 0.0006 + 0.0016 * smooth(0.80, 0.97, v)
    return w * amp * math.sin(math.pi * u)


def zipper(v):
    return 0.0016 * (math.exp(-((v - 0.887) / 0.005) ** 2) + math.exp(-((v - 0.877) / 0.005) ** 2))


def build_rows():
    # hauteur réelle de chaque rangée : la longueur du film au centre reste H_FLAT
    vs = [j / NV for j in range(NV + 1)]
    zs, z = [0.0], 0.0
    for j in range(1, NV + 1):
        dv = (vs[j] - vs[j - 1]) * H_FLAT
        dd = depth(vs[j]) - depth(vs[j - 1])
        z += math.sqrt(max(dv * dv - dd * dd, 1e-12))
        zs.append(z)
    rows = []
    for j, v in enumerate(vs):
        b, p = depth(v), profile_exp(v)
        a = solve_half_width(b, p)
        rows.append((zs[j], resample(section(a, b, p), NU), a))
    return vs, rows


def make_mesh():
    vs, rows = build_rows()
    bm = bmesh.new()
    uv = bm.loops.layers.uv.new("UVMap")
    grids = {}
    for side, sign, phase in (("front", -1, 0.0), ("back", 1, 1.3)):
        grid = []
        for j, (zh, pts, a) in enumerate(rows):
            v = vs[j]
            row = []
            for i, (x, d) in enumerate(pts):
                u = i / NU
                fade = 1 - smooth(0.965, 1.0, v)      # la rangée du haut se referme à plat
                off = d + (wrinkle(u, v, phase) + zipper(v) * math.sin(math.pi * u)) * fade
                # face avant vue de face : u de gauche à droite ; face arrière : miroir
                xx = x if side == "front" else -x
                row.append(bm.verts.new((xx, sign * off, zh)))
            grid.append(row)
        grids[side] = grid
    bm.verts.ensure_lookup_table()

    def quad(vs4, uvs4, mat):
        f = bm.faces.new(vs4)
        f.material_index = mat
        for loop, t in zip(f.loops, uvs4):
            loop[uv].uv = t
        return f

    for side, mat in (("front", 0), ("back", 1)):
        g = grids[side]
        for j in range(NV):
            for i in range(NU):
                u0, u1, v0, v1 = i / NU, (i + 1) / NU, vs[j], vs[j + 1]
                if side == "front":
                    quad([g[j][i], g[j][i + 1], g[j + 1][i + 1], g[j + 1][i]],
                         [(u0, v0), (u1, v0), (u1, v1), (u0, v1)], mat)
                else:
                    quad([g[j][i + 1], g[j][i], g[j + 1][i], g[j + 1][i + 1]],
                         [(u1, v0), (u0, v0), (u0, v1), (u1, v1)], mat)

    # fond (soufflet) : relie la rangée basse avant à la rangée basse arrière
    fr, bk = grids["front"][0], grids["back"][0]
    NS = 10
    ring = []
    for i in range(NU + 1):
        x0, y0, _ = fr[i].co
        x1, y1, _ = bk[NU - i].co
        col = [fr[i]]
        for k in range(1, NS):
            t = k / NS
            col.append(bm.verts.new((x0 + (x1 - x0) * t, y0 + (y1 - y0) * t, -0.002 * math.sin(math.pi * t))))
        col.append(bk[NU - i])
        ring.append(col)
    for i in range(NU):
        for k in range(NS):
            quad([ring[i + 1][k], ring[i][k], ring[i][k + 1], ring[i + 1][k + 1]],
                 [(0, 0), (1, 0), (1, 1), (0, 1)], 2)

    # soudures latérales (bandes plates, double face)
    for side_i, out_dir in ((0, -1), (NU, 1)):
        prev = None
        for j, (zh, pts, a) in enumerate(rows):
            seam = grids["front"][j][side_i]
            outer = bm.verts.new((seam.co.x + out_dir * FLANGE, 0.0, seam.co.z))
            if prev:
                ps, po = prev
                vs4 = [ps, seam, outer, po] if out_dir > 0 else [po, outer, seam, ps]
                quad(vs4, [(0, 0), (0, 1), (1, 1), (1, 0)], 3)
            prev = (seam, outer)
    # bande de soudure du haut
    top_f = grids["front"][NV]
    prev = None
    for i in range(NU + 1):
        s = top_f[i]
        o = bm.verts.new((s.co.x, 0.0, s.co.z + FLANGE * 0.8))
        if prev:
            ps, po = prev
            quad([ps, s, o, po], [(0, 0), (1, 0), (1, 1), (0, 1)], 3)
        prev = (s, o)

    bmesh.ops.remove_doubles(bm, verts=[v for v in bm.verts if abs(v.co.y) < 1e-6], dist=1e-6)
    bmesh.ops.recalc_face_normals(bm, faces=[f for f in bm.faces if f.material_index != 3])
    me = bpy.data.meshes.new("SachetPlacali")
    bm.to_mesh(me)
    bm.free()
    for p in me.polygons:
        p.use_smooth = p.material_index != 3    # soudures à plat : pas de liseré sombre sur les bords
    # arêtes vives là où les deux faces se rejoignent (haut du sachet) : sinon la normale
    # « lissée » y fait la moyenne de l'avant et de l'arrière et dessine un liseré sombre
    me.set_sharp_from_angle(angle=math.radians(55))
    return me


def material(name, color=None, tex=None, rough=0.58, coat=0.08):
    m = bpy.data.materials.new(name)
    m.use_nodes = True
    nt = m.node_tree
    bsdf = nt.nodes["Principled BSDF"]
    bsdf.inputs["Roughness"].default_value = rough
    bsdf.inputs["Coat Weight"].default_value = coat
    bsdf.inputs["Coat Roughness"].default_value = 0.22
    bsdf.inputs["Specular IOR Level"].default_value = 0.38
    if tex:
        img = bpy.data.images.load(tex)
        node = nt.nodes.new("ShaderNodeTexImage")
        node.image = img
        node.interpolation = "Cubic"
        nt.links.new(node.outputs["Color"], bsdf.inputs["Base Color"])
    else:
        bsdf.inputs["Base Color"].default_value = (*color, 1)
    return m


def build():
    bpy.ops.wm.read_factory_settings(use_empty=True)
    me = make_mesh()
    me.materials.append(material("Face avant", tex=os.path.join(HERE, "tex-front.jpg")))
    me.materials.append(material("Face arriere", tex=os.path.join(HERE, "tex-back.jpg")))
    me.materials.append(material("Fond", color=(0.80, 0.78, 0.72), rough=0.5, coat=0.3))
    soudure = material("Soudure", color=(0.78, 0.80, 0.81), rough=0.3, coat=0.5)
    soudure.use_backface_culling = False
    me.materials.append(soudure)
    ob = bpy.data.objects.new("Placali du Roi", me)
    bpy.context.scene.collection.objects.link(ob)
    return ob


def export_glb(ob):
    for o in bpy.context.scene.objects:
        o.select_set(o == ob)
    bpy.context.view_layer.objects.active = ob
    bpy.ops.export_scene.gltf(
        filepath=os.path.join(OUT, "placali-du-roi.glb"), export_format="GLB",
        use_selection=True, export_apply=True, export_yup=True,
        export_image_format="JPEG", export_image_quality=86, export_jpeg_quality=86,
        export_cameras=False, export_lights=False, export_animations=False,
        export_extras=False, export_tangents=False,
    )


def stage(ob, background, floor=True):
    sc = bpy.context.scene
    sc.render.engine = "BLENDER_EEVEE"
    world = bpy.data.worlds.new("Monde")
    sc.world = world
    world.use_nodes = True
    nt = world.node_tree
    env = nt.nodes.new("ShaderNodeTexEnvironment")
    env.image = bpy.data.images.load(os.path.join(bpy.utils.system_resource("DATAFILES", path="studiolights/world"), "studio.exr"))
    bg = nt.nodes["Background"]
    bg.inputs["Strength"].default_value = 0.32
    nt.links.new(env.outputs["Color"], bg.inputs["Color"])
    if background is not None:
        # fond uni de la vidéo (couleur de la marque) sans perdre l'éclairage studio
        mix = nt.nodes.new("ShaderNodeMixShader")
        lp = nt.nodes.new("ShaderNodeLightPath")
        flat = nt.nodes.new("ShaderNodeBackground")
        flat.inputs["Color"].default_value = (*background, 1)
        out = nt.nodes["World Output"]
        nt.links.new(lp.outputs["Is Camera Ray"], mix.inputs["Fac"])
        nt.links.new(bg.outputs["Background"], mix.inputs[1])
        nt.links.new(flat.outputs["Background"], mix.inputs[2])
        nt.links.new(mix.outputs["Shader"], out.inputs["Surface"])

    def area(name, loc, energy, size, color=(1, 1, 1)):
        l = bpy.data.lights.new(name, "AREA")
        l.energy, l.size, l.color = energy, size, color
        o = bpy.data.objects.new(name, l)
        o.location = loc
        sc.collection.objects.link(o)
        d = Vector((0, 0, 0.15)) - o.location
        o.rotation_euler = d.to_track_quat("-Z", "Y").to_euler()
    area("Cle", (-0.95, -0.35, 0.85), 55, 0.7)
    area("Contre", (0.7, 0.6, 0.55), 30, 0.5, (1.0, 0.86, 0.62))   # liseré doré
    area("Remplissage", (0.8, -0.6, 0.2), 4, 0.8)

    if floor:
        bpy.ops.mesh.primitive_plane_add(size=6, location=(0, 0, -0.001))
        fl = bpy.context.active_object
        fm = bpy.data.materials.new("Sol")
        fm.use_nodes = True
        b = fm.node_tree.nodes["Principled BSDF"]
        b.inputs["Base Color"].default_value = (*(background or (0.9, 0.9, 0.9)), 1)
        b.inputs["Roughness"].default_value = 0.9
        fl.data.materials.append(fm)

    cam = bpy.data.objects.new("Camera", bpy.data.cameras.new("Camera"))
    cam.data.lens = 95
    sc.collection.objects.link(cam)
    sc.camera = cam
    cam.location = (0.0, -1.18, 0.32)
    d = Vector((0, 0, 0.152)) - cam.location
    cam.rotation_euler = d.to_track_quat("-Z", "Y").to_euler()
    sc.view_settings.view_transform = "Standard"   # couleurs fidèles de l'étiquette
    sc.view_settings.exposure = -0.35                # le blanc du sachet garde son modelé
    try:
        sc.view_settings.look = "AgX - Medium High Contrast"
    except TypeError:
        pass
    return cam


def stills(ob):
    sc = bpy.context.scene
    stage(ob, None, floor=False)
    sc.render.film_transparent = True
    sc.render.resolution_x, sc.render.resolution_y = 1000, 1200
    sc.render.image_settings.file_format = "PNG"
    sc.render.image_settings.color_mode = "RGBA"
    for name, angle in (("face", -22), ("dos", 180 + 22), ("profil", 70)):
        ob.rotation_euler = (0, 0, math.radians(angle))
        sc.render.filepath = os.path.join(OUT, f"rendu-{name}.png")
        bpy.ops.render.render(write_still=True)


def turntable(ob):
    sc = bpy.context.scene
    green = (0.0185, 0.0415, 0.0235)   # #1b3d26 environ, en linéaire
    stage(ob, green, floor=True)
    sc.render.film_transparent = False
    sc.render.resolution_x = sc.render.resolution_y = 1080
    sc.frame_start, sc.frame_end = 1, 144
    sc.render.fps = 24
    sc.eevee.taa_render_samples = 32
    prefs = bpy.context.preferences.edit
    prefs.keyframe_new_interpolation_type = "LINEAR"     # tour complet à vitesse constante
    for f in (1, 145):
        ob.rotation_euler = (0, 0, math.radians(-22 + 360 * (f - 1) / 144))
        ob.keyframe_insert("rotation_euler", index=2, frame=f)
    prefs.keyframe_new_interpolation_type = "SINE"       # léger flottement
    for f, zz in ((1, 0.0), (37, 0.012), (73, 0.0), (109, 0.012), (145, 0.0)):
        ob.location.z = zz
        ob.keyframe_insert("location", index=2, frame=f)
    sc.frame_end = 144                                    # 145 = 1 : boucle parfaite
    if hasattr(sc.render.image_settings, "media_type"):   # Blender 5 : la vidéo est un « média »
        sc.render.image_settings.media_type = "VIDEO"
    sc.render.image_settings.file_format = "FFMPEG"
    sc.render.ffmpeg.format = "MPEG4"
    sc.render.ffmpeg.codec = "H264"
    sc.render.ffmpeg.constant_rate_factor = "HIGH"
    sc.render.filepath = os.path.join(OUT, "placali-du-roi-360.mp4")
    bpy.ops.render.render(animation=True)


ob = build()
print("VERTS", len(ob.data.vertices), "FACES", len(ob.data.polygons),
      "DIMS", tuple(round(d, 4) for d in ob.dimensions))
if "glb" in TODO:
    export_glb(ob)
    print("GLB", os.path.getsize(os.path.join(OUT, "placali-du-roi.glb")))
if "stills" in TODO:
    stills(ob)
if "turntable" in TODO:
    turntable(ob)
print("DONE")
