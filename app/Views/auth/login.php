<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title><?= $title ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        display: ['Playfair Display', 'serif'],
                        body: ['DM Sans', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50:  '#FFF8F0',
                            100: '#FDECD8',
                            200: '#FAD4A8',
                            400: '#F4A044',
                            500: '#E8851A',
                            600: '#C96810',
                            700: '#A34E0A',
                            800: '#7D3806',
                            900: '#3D1A02',
                        },
                        slate: {
                            850: '#1a2233',
                            950: '#0d1321',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'DM Sans', sans-serif; }
        .food-pattern {
            background-image: radial-gradient(circle at 20% 50%, rgba(248,160,68,0.08) 0%, transparent 50%),
                              radial-gradient(circle at 80% 20%, rgba(232,133,26,0.06) 0%, transparent 40%),
                              radial-gradient(circle at 60% 80%, rgba(201,104,16,0.05) 0%, transparent 40%);
        }
        .panel-bg {
            background: linear-gradient(160deg, #1e2d40 0%, #0f1923 60%, #1a0d00 100%);
        }
        .input-focus:focus {
            outline: none;
            border-color: #F4A044;
            box-shadow: 0 0 0 3px rgba(244,160,68,0.15);
        }
        .btn-primary {
            background: linear-gradient(135deg, #E8851A 0%, #C96810 100%);
            transition: all 0.2s ease;
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 24px rgba(232,133,26,0.35);
        }
        .btn-primary:active { transform: translateY(0); }

        /* floating food icons */
        .float-icon {
            animation: floatY 4s ease-in-out infinite;
            opacity: 0.12;
        }
        .float-icon:nth-child(2) { animation-delay: 1.2s; }
        .float-icon:nth-child(3) { animation-delay: 2.4s; }
        .float-icon:nth-child(4) { animation-delay: 0.6s; }
        @keyframes floatY {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-12px) rotate(4deg); }
        }
        .slide-in {
            animation: slideIn 0.5s cubic-bezier(0.16,1,0.3,1) both;
        }
        @keyframes slideIn {
            from { opacity:0; transform: translateX(24px); }
            to   { opacity:1; transform: translateX(0); }
        }
        .badge-pill {
            background: rgba(244,160,68,0.15);
            border: 1px solid rgba(244,160,68,0.3);
        }
    </style>
</head>
<body class="min-h-screen flex items-stretch food-pattern bg-slate-950">

    <div class="w-full flex flex-col md:flex-row min-h-screen xl:max-w-screen-2xl xl:mx-auto xl:shadow-2xl overflow-hidden">

        <!-- LEFT PANEL: Brand -->
        <div class="panel-bg relative flex flex-col justify-between p-8 sm:p-10 md:p-12 xl:p-16 md:w-5/12 xl:w-2/5 overflow-hidden min-h-[280px] md:min-h-screen">

            <!-- Floating decorative icons -->
            <div class="absolute inset-0 pointer-events-none select-none">
                <span class="float-icon absolute top-16 left-10 text-brand-400 text-5xl">🍜</span>
                <span class="float-icon absolute top-1/3 right-8 text-brand-400 text-4xl">☕</span>
                <span class="float-icon absolute bottom-36 left-14 text-brand-400 text-4xl">🍔</span>
                <span class="float-icon absolute bottom-16 right-10 text-brand-400 text-3xl">🍕</span>
            </div>

            <!-- Top: Logo -->
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-10 h-10 rounded-xl bg-brand-500 flex items-center justify-center">
                        <i class="fas fa-store text-white text-lg"></i>
                    </div>
                    <span class="font-display text-white text-2xl font-bold tracking-tight">MultiPOS</span>
                </div>
                <span class="badge-pill text-brand-400 text-xs font-body px-3 py-1 rounded-full">
                    MultiPOS, X and Y branch
                </span>
            </div>

            <!-- Middle: Headline -->
            <div class="my-8 relative z-10">
                <p class="text-brand-400 text-sm font-body font-medium uppercase tracking-widest mb-3">Welcome back</p>
                <h1 class="font-display text-white text-4xl sm:text-5xl xl:text-6xl font-black leading-tight">
                    Every great<br>
                    <span class="text-brand-400">meal</span> starts<br>
                    here.
                </h1>
                <p class="text-slate-400 font-body text-sm mt-4 leading-relaxed">
                    Powering cafés, fast food chains,<br>restaurants & cafeterias across the country.
                </p>
            </div>

            <!-- Bottom: Feature pills -->
            <div class="flex flex-wrap gap-2 relative z-10">
                <span class="text-xs font-body text-slate-400 bg-white/5 border border-white/10 px-3 py-1.5 rounded-full">
                    <i class="fas fa-chart-bar mr-1 text-brand-400"></i> Sales Analytics
                </span>
                <span class="text-xs font-body text-slate-400 bg-white/5 border border-white/10 px-3 py-1.5 rounded-full">
                    <i class="fas fa-boxes mr-1 text-brand-400"></i> Inventory
                </span>
                <span class="text-xs font-body text-slate-400 bg-white/5 border border-white/10 px-3 py-1.5 rounded-full">
                    <i class="fas fa-users mr-1 text-brand-400"></i> Multi-Branch
                </span>
            </div>
        </div>

        <!-- RIGHT PANEL: Login Form -->
        <div class="bg-white flex-1 flex flex-col justify-center px-10 py-12 slide-in">

            <div class="max-w-sm mx-auto w-full">

                <!-- Header -->
                <div class="mb-8">
                    <h2 class="font-display text-slate-900 text-3xl font-bold">Staff Login</h2>
                    <p class="text-slate-500 font-body text-sm mt-1">Sign in to access your dashboard</p>
                </div>

                <!-- Flash messages -->
                <?php if (session()->getFlashdata('error')): ?>
                    <div class="mb-5 flex items-start gap-3 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm font-body">
                        <i class="fas fa-exclamation-circle mt-0.5 flex-shrink-0"></i>
                        <span><?= session()->getFlashdata('error') ?></span>
                    </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('success')): ?>
                    <div class="mb-5 flex items-start gap-3 bg-green-50 border border-green-200 text-green-700 rounded-xl p-4 text-sm font-body">
                        <i class="fas fa-check-circle mt-0.5 flex-shrink-0"></i>
                        <span><?= session()->getFlashdata('success') ?></span>
                    </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('message')): ?>
                    <div class="mb-5 flex items-start gap-3 bg-blue-50 border border-blue-200 text-blue-700 rounded-xl p-4 text-sm font-body">
                        <i class="fas fa-info-circle mt-0.5 flex-shrink-0"></i>
                        <span><?= session()->getFlashdata('message') ?></span>
                    </div>
                <?php endif; ?>

                <!-- Form -->
                <form action="<?= base_url('auth/login') ?>" method="post" class="space-y-5">
                    <?= csrf_field() ?>

                    <!-- Username -->
                    <div>
                        <label for="username" class="block text-slate-700 font-body text-sm font-medium mb-1.5">Username</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm">
                                <i class="fas fa-user"></i>
                            </span>
                            <input
                                type="text"
                                id="username"
                                name="username"
                                value="<?= old('username') ?>"
                                placeholder="Enter your username"
                                required
                                class="input-focus w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-900 text-sm font-body placeholder-slate-400 transition-all duration-200"
                            >
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <div class="flex justify-between items-center mb-1.5">
                            <label for="password" class="block text-slate-700 font-body text-sm font-medium">Password</label>
                        </div>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                required
                                class="input-focus w-full pl-10 pr-12 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-900 text-sm font-body placeholder-slate-400 transition-all duration-200"
                            >
                            <button type="button"
                                onclick="togglePassword()"
                                class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors"
                                tabindex="-1">
                                <i class="fas fa-eye text-sm" id="eye-icon"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="btn-primary w-full text-white font-body font-semibold text-sm py-3.5 rounded-xl mt-2">
                        <i class="fas fa-sign-in-alt mr-2"></i> Sign In
                    </button>
                </form>

                <!-- Demo credentials -->
                <div class="mt-8 p-4 bg-brand-50 border border-brand-200 rounded-xl">
                    <p class="text-brand-700 font-body text-xs font-semibold mb-2 uppercase tracking-wide">
                        <i class="fas fa-key mr-1"></i> Demo Credentials
                    </p>
                    <div class="space-y-1 text-xs font-body text-slate-600">
                        <div class="flex justify-between">
                            <span class="text-slate-500">System Admin</span>
                            <span class="font-medium text-slate-700">admin / password</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Jollibee</span>
                            <span class="font-medium text-slate-700">jollibee_manager / password</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Kamayan BBQ</span>
                            <span class="font-medium text-slate-700">kamayan_manager / password</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Max's Restaurant</span>
                            <span class="font-medium text-slate-700">maxs_manager / password</span>
                        </div>
                    </div>
                </div>

                <!-- Back link -->
                <div class="text-center mt-5">
                    <a href="/" class="text-slate-400 hover:text-brand-500 text-sm font-body transition-colors">
                        <i class="fas fa-arrow-left mr-1"></i> Back to Home
                    </a>
                </div>

            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const pwd = document.getElementById('password');
            const icon = document.getElementById('eye-icon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                pwd.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>
</body>
</html>