<x-app-layout>
    <div class="max-w-6xl mx-auto px-6 py-10">

        <div class="flex items-center gap-2 text-[13px] text-gray-400 mb-8 font-medium tracking-wide uppercase">
            <a href="{{ url('/dashboard') }}" class="hover:text-green-700 transition-colors">App</a>
            <span class="text-gray-300">/</span>
            <span class="text-gray-600">Settings</span>
        </div>

        <div class="flex flex-col md:flex-row gap-12">
            
            <div class="w-full md:w-64 flex-shrink-0">
                <div class="sticky top-24">
                    <h1 class="font-serif-display text-3xl text-gray-900 mb-6">Settings</h1>
                    <nav class="flex flex-col space-y-1">
                        <a href="#profile-info" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-semibold text-green-800 bg-green-50 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            Profile Information
                        </a>
                        <a href="#update-password" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors">
                            <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            Security & Password
                        </a>
                        <a href="#delete-account" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50 transition-colors mt-6">
                            <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            Danger Zone
                        </a>
                    </nav>
                </div>
            </div>

            <div class="flex-1 space-y-10">

                <div id="profile-info" class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden scroll-mt-24">
                    <div class="px-8 py-5 border-b border-gray-100">
                        <h2 class="font-serif-display text-xl text-gray-900">Personal Data</h2>
                        <p class="text-[13px] text-gray-400 mt-1">Update your account's profile information and email address.</p>
                    </div>
                    <div class="p-8 bg-white profile-form-wrapper">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>

                <div id="update-password" class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden scroll-mt-24">
                    <div class="px-8 py-5 border-b border-gray-100">
                        <h2 class="font-serif-display text-xl text-gray-900">Change Password</h2>
                        <p class="text-[13px] text-gray-400 mt-1">Ensure your account is using a long, random password to stay secure.</p>
                    </div>
                    <div class="p-8 bg-white profile-form-wrapper">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>

                <div id="delete-account" class="bg-red-50 border border-red-100 rounded-2xl shadow-sm overflow-hidden scroll-mt-24 mb-20">
                    <div class="px-8 py-5 border-b border-red-100 bg-white">
                        <h2 class="font-serif-display text-xl text-red-700">Delete Account</h2>
                        <p class="text-[13px] text-red-500/80 mt-1">Once your account is deleted, all of its resources and data will be permanently deleted.</p>
                    </div>
                    <div class="p-8 profile-form-wrapper danger-zone">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>

            </div>
        </div>
    </div>

    <style>
        html { scroll-behavior: smooth; }
        
        .profile-form-wrapper header { display: none !important; }
        .profile-form-wrapper p.mt-1.text-sm.text-gray-600 { display: none !important; }
        
        .profile-form-wrapper label {
            display: block;
            font-size: 0.75rem;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 8px;
        }

        .profile-form-wrapper input[type="text"],
        .profile-form-wrapper input[type="email"],
        .profile-form-wrapper input[type="password"] {
            width: 100%;
            max-width: 28rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.875rem;
            color: #1f2937;
            background-color: #f9fafb;
            outline: none;
            transition: all 0.2s ease;
            box-shadow: inset 0 1px 2px rgba(0,0,0,0.02);
        }

        .profile-form-wrapper input:focus {
            background-color: #fff;
            border-color: #15803d;
            box-shadow: 0 0 0 3px rgba(21,128,61,0.1);
        }

        .profile-form-wrapper button[type="submit"],
        .profile-form-wrapper .inline-flex.items-center.px-4.py-2.bg-gray-800 {
            background-color: #15803d !important;
            color: #ffffff !important;
            padding: 10px 20px !important;
            border-radius: 8px !important;
            font-size: 0.875rem !important;
            font-weight: 600 !important;
            letter-spacing: normal !important;
            text-transform: none !important;
            border: none !important;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05) !important;
            transition: all 0.2s ease !important;
        }
        
        .profile-form-wrapper button[type="submit"]:hover,
        .profile-form-wrapper .inline-flex.items-center.px-4.py-2.bg-gray-800:hover {
            background-color: #166534 !important;
            transform: translateY(-1px);
        }

        .danger-zone button[type="submit"],
        .danger-zone .inline-flex.items-center.px-4.py-2.bg-red-600 {
            background-color: #dc2626 !important;
        }
        .danger-zone button[type="submit"]:hover,
        .danger-zone .inline-flex.items-center.px-4.py-2.bg-red-600:hover {
            background-color: #b91c1c !important;
        }

        .max-w-xl { max-width: 100% !important; }
        .space-y-6 > * + * { margin-top: 1.5rem !important; }
        .mt-6 { margin-top: 1.5rem !important; }
        .flex.items-center.gap-4 { margin-top: 2rem !important; padding-top: 1.5rem; border-top: 1px solid #f3f4f6;}
        
        .text-red-600 { color: #ef4444 !important; font-size: 0.75rem !important; margin-top: 6px !important; }
        .text-sm.text-gray-600[x-show="show"] { color: #15803d !important; font-weight: 600; background: #f0fdf4; padding: 4px 10px; border-radius: 6px;}
    </style>
</x-app-layout>