<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - OptiTrack Pro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; margin: 0; overflow: hidden; background: #0f172a; }
        .glass { background: rgba(30,41,59,0.75); backdrop-filter: blur(14px); border: 1px solid rgba(255,255,255,0.09); }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen text-slate-200">
    <div id="c3d" style="position:absolute;top:0;left:0;width:100%;height:100%;z-index:0;"></div>

    <div class="glass p-8 rounded-2xl shadow-2xl w-full max-w-md relative z-10">
        <div class="text-center mb-7">
            <h1 class="text-2xl font-bold text-white">Create Account</h1>
            <p class="text-sm text-slate-400 mt-1">Join the OptiTrack Pro platform</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="bg-red-500/20 border border-red-500/40 text-red-300 px-4 py-2.5 rounded-lg mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="bg-green-500/20 border border-green-500/40 text-green-300 px-4 py-2.5 rounded-lg mb-4 text-sm"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php $base = defined('BASE_URL') ? BASE_URL : ''; ?>
        <form action="<?= $base ?>/register" method="POST" class="space-y-4">

            <!-- CSRF token — required by AuthController::register() -->
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

            <div>
                <label class="block text-xs font-medium text-slate-400 mb-1.5">Username</label>
                <input type="text" name="username" required
                    class="w-full px-3.5 py-2.5 bg-slate-800/60 border border-slate-600 rounded-lg text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                    placeholder="Choose a username">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-400 mb-1.5">Email Address</label>
                <input type="email" name="email" required
                    class="w-full px-3.5 py-2.5 bg-slate-800/60 border border-slate-600 rounded-lg text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                    placeholder="admin@university.edu">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-400 mb-1.5">Password</label>
                <input type="password" name="password" required
                    class="w-full px-3.5 py-2.5 bg-slate-800/60 border border-slate-600 rounded-lg text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                    placeholder="Minimum 8 characters">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-400 mb-1.5">Confirm Password</label>
                <input type="password" name="password2" required
                    class="w-full px-3.5 py-2.5 bg-slate-800/60 border border-slate-600 rounded-lg text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                    placeholder="Repeat password">
            </div>

            <button type="submit"
                class="w-full bg-blue-600 hover:bg-blue-500 text-white font-semibold py-2.5 rounded-lg shadow-lg shadow-blue-500/20 transition-all mt-2 text-sm">
                Create Account
            </button>
        </form>

        <p class="text-center mt-5 text-sm text-slate-500">
            Already have an account?
            <a href="<?= $base ?>/login" class="text-blue-400 hover:text-blue-300">Sign in</a>
        </p>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script>
        const s = new THREE.Scene(), c = new THREE.PerspectiveCamera(75, innerWidth/innerHeight, .1, 1000),
              r = new THREE.WebGLRenderer({ alpha: true, antialias: true });
        r.setSize(innerWidth, innerHeight);
        document.getElementById('c3d').appendChild(r.domElement);
        s.fog = new THREE.FogExp2('#0f172a', .003);
        c.position.z = 12;
        const nodes = [], g = new THREE.IcosahedronGeometry(.8, 1),
              m = new THREE.MeshBasicMaterial({ color: 0x6366f1, wireframe: true, transparent: true, opacity: .25 });
        for (let i = 0; i < 25; i++) {
            const mesh = new THREE.Mesh(g, m);
            mesh.position.set((Math.random()-.5)*35, (Math.random()-.5)*35, (Math.random()-.5)*35-15);
            mesh.userData.rx = (Math.random()-.5)*.015;
            mesh.userData.ry = (Math.random()-.5)*.015;
            s.add(mesh); nodes.push(mesh);
        }
        let mx = 0, my = 0;
        document.addEventListener('mousemove', e => {
            mx = (e.clientX - innerWidth/2) * .0008;
            my = (e.clientY - innerHeight/2) * .0008;
        });
        (function animate() {
            requestAnimationFrame(animate);
            nodes.forEach(n => { n.rotation.x += n.userData.rx; n.rotation.y += n.userData.ry; });
            c.position.x += (mx*.5 - c.position.x) * .05;
            c.position.y += (-my*.5 - c.position.y) * .05;
            c.lookAt(s.position);
            r.render(s, c);
        })();
        window.addEventListener('resize', () => {
            c.aspect = innerWidth/innerHeight;
            c.updateProjectionMatrix();
            r.setSize(innerWidth, innerHeight);
        });
    </script>
</body>
</html>