<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'OptiTrack Pro' ?></title>
    <!-- Tailwind CSS (CDN for simplicity in this setup, can be compiled locally) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { margin: 0; overflow: hidden; background-color: #0f172a; }
        #canvas-container { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; }
        .glass-panel {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen text-slate-200">
    
    <div id="canvas-container"></div>

    <div class="glass-panel p-8 rounded-2xl shadow-2xl w-full max-w-md relative z-10 border-t border-l border-slate-600">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-white tracking-wider flex items-center justify-center gap-2">
                <svg class="w-8 h-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                OptiTrack Pro
            </h1>
            <p class="text-sm text-slate-400 mt-2">Network Device Monitoring Platform</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="bg-red-500/20 border border-red-500/50 text-red-200 px-4 py-3 rounded mb-6 text-sm text-center">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php 
            $base = defined('BASE_URL') ? BASE_URL : '';
        ?>
        <form action="<?= $base ?>/login" method="POST" class="space-y-6">
            <div>
                <label for="username" class="block text-sm font-medium text-slate-400 mb-2">Username</label>
                <input type="text" id="username" name="username" required
                    class="w-full px-4 py-3 bg-slate-800/50 border border-slate-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white placeholder-slate-500 transition-all"
                    placeholder="Enter admin">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-400 mb-2">Password</label>
                <div class="relative">
                    <input type="password" id="password" name="password" required
                        class="w-full px-4 py-3 pr-12 bg-slate-800/50 border border-slate-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white placeholder-slate-500 transition-all"
                        placeholder="Enter your password">
                    <button type="button" id="togglePassword"
                        onclick="togglePasswordVisibility()"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white transition-colors focus:outline-none"
                        title="Show/hide password">
                        <!-- Eye icon (shown when password is hidden) -->
                        <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <!-- Eye-off icon (shown when password is visible) -->
                        <svg id="eyeOffIcon" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.956 9.956 0 012.223-3.592M6.53 6.53A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.978 9.978 0 01-4.293 5.425M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.121.879M3 3l18 18" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center text-slate-400 cursor-pointer hover:text-white transition-colors">
                    <input type="checkbox" class="form-checkbox bg-slate-800 border-slate-600 text-blue-500 rounded focus:ring-blue-500 mr-2"> 
                    Remember me
                </label>
                <a href="<?= $base ?>/forgot-password" class="text-blue-400 hover:text-blue-300 transition-colors">Forgot password?</a>
            </div>

            <button type="submit" 
                class="w-full bg-blue-600 hover:bg-blue-500 text-white font-semibold py-3 px-4 rounded-lg shadow-lg hover:shadow-blue-500/30 transition-all duration-300">
                Sign In to Dashboard
            </button>
        </form>

        <p class="text-center text-sm text-slate-400 mt-6">
            Don't have an account?
            <a href="<?= $base ?>/register" class="text-blue-400 hover:text-blue-300 font-medium transition-colors">Create one</a>
        </p>
    </div>


    <!-- Three.js Integration -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script>
        // Setup Three.js Scene
        const scene = new THREE.Scene();
        // Add subtle fog to blend into the background color
        scene.fog = new THREE.FogExp2('#0f172a', 0.002);
        
        const camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.1, 1000);
        const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
        
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.setPixelRatio(window.devicePixelRatio);
        document.getElementById('canvas-container').appendChild(renderer.domElement);

        // Create glowing network nodes (representing projectors)
        const geometry = new THREE.IcosahedronGeometry(1, 1);
        const nodeMaterial = new THREE.MeshBasicMaterial({ 
            color: 0x3b82f6, 
            wireframe: true,
            transparent: true,
            opacity: 0.3
        });

        const nodes = [];
        const numNodes = 30;

        for (let i = 0; i < numNodes; i++) {
            const mesh = new THREE.Mesh(geometry, nodeMaterial);
            mesh.position.x = (Math.random() - 0.5) * 40;
            mesh.position.y = (Math.random() - 0.5) * 40;
            mesh.position.z = (Math.random() - 0.5) * 40 - 20; // push into background
            
            // Random rotation speeds
            mesh.userData.rx = (Math.random() - 0.5) * 0.02;
            mesh.userData.ry = (Math.random() - 0.5) * 0.02;
            
            scene.add(mesh);
            nodes.push(mesh);
        }

        // Draw connecting lines between close nodes
        const lineMaterial = new THREE.LineBasicMaterial({ 
            color: 0x3b82f6, 
            transparent: true, 
            opacity: 0.15 
        });

        const linesContext = new THREE.Group();
        scene.add(linesContext);

        camera.position.z = 15;

        // Smooth Mouse interaction
        let mouseX = 0;
        let mouseY = 0;
        let targetX = 0;
        let targetY = 0;

        document.addEventListener('mousemove', (e) => {
            mouseX = (e.clientX - window.innerWidth / 2) * 0.001;
            mouseY = (e.clientY - window.innerHeight / 2) * 0.001;
        });

        function updateLines() {
            // Rebuild lines based on distance
            while(linesContext.children.length > 0){ 
                linesContext.remove(linesContext.children[0]); 
            }

            for(let i=0; i < nodes.length; i++) {
                for(let j=i+1; j < nodes.length; j++) {
                    const dist = nodes[i].position.distanceTo(nodes[j].position);
                    if (dist < 12) {
                        const lineGeo = new THREE.BufferGeometry().setFromPoints([nodes[i].position, nodes[j].position]);
                        const line = new THREE.Line(lineGeo, lineMaterial);
                        // Make closer lines more opaque
                        line.material.opacity = 0.2 * (1 - dist/12);
                        linesContext.add(line);
                    }
                }
            }
        }

        function animate() {
            requestAnimationFrame(animate);

            // Interpolate camera movement for smoothness
            targetX = mouseX * 0.5;
            targetY = mouseY * 0.5;
            
            camera.position.x += (targetX - camera.position.x) * 0.05;
            camera.position.y += (-targetY - camera.position.y) * 0.05;
            camera.lookAt(scene.position);

            // Rotate individual nodes
            nodes.forEach(node => {
                node.rotation.x += node.userData.rx;
                node.rotation.y += node.userData.ry;
                
                // Slow drift
                node.position.x += Math.sin(Date.now() * 0.001 + node.userData.rx * 100) * 0.01;
                node.position.y += Math.cos(Date.now() * 0.001 + node.userData.ry * 100) * 0.01;
            });

            // Rebuild network connections (expensive, so could throttle in prod, but fine here)
            if(Math.random() > 0.8) updateLines();

            renderer.render(scene, camera);
        }

        animate();

        // Responsive resize
        window.addEventListener('resize', () => {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
        });

        // Password visibility toggle
        function togglePasswordVisibility() {
            const input = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            const eyeOffIcon = document.getElementById('eyeOffIcon');
            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.classList.add('hidden');
                eyeOffIcon.classList.remove('hidden');
            } else {
                input.type = 'password';
                eyeIcon.classList.remove('hidden');
                eyeOffIcon.classList.add('hidden');
            }
        }
    </script>
</body>
</html>
