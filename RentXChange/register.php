<?php
require_once 'config/session.php';
require_once 'config/error_handler.php';

// Redirect if already logged in
if (SessionManager::isLoggedIn()) {
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - RentXChange</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .floating {
            animation: floating 3s ease-in-out infinite;
        }
        @keyframes floating {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        .form-slide-in {
            animation: slideInUp 0.8s ease-out;
        }
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .input-focus {
            transition: all 0.3s ease;
        }
        .input-focus:focus {
            transform: scale(1.02);
            box-shadow: 0 0 20px rgba(102, 126, 234, 0.3);
        }
        .password-strength {
            transition: all 0.3s ease;
        }
        .strength-weak { background: linear-gradient(90deg, #ef4444 0%, #ef4444 25%, #e5e7eb 25%, #e5e7eb 100%); }
        .strength-medium { background: linear-gradient(90deg, #f59e0b 0%, #f59e0b 50%, #e5e7eb 50%, #e5e7eb 100%); }
        .strength-strong { background: linear-gradient(90deg, #10b981 0%, #10b981 75%, #e5e7eb 75%, #e5e7eb 100%); }
        .strength-very-strong { background: linear-gradient(90deg, #059669 0%, #059669 100%); }
        
        /* Compact form design for single screen */
        .compact-form {
            max-height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        
        .form-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .form-full-width {
            grid-column: 1 / -1;
        }
        
        .form-half-width {
            grid-column: span 1;
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            .compact-form {
                padding: 1rem;
            }
            .compact-input {
                padding: 0.5rem 0.75rem;
            }
        }
        
        @media (max-width: 480px) {
            .form-grid {
                gap: 0.75rem;
            }
            .compact-spacing {
                gap: 0.75rem;
            }
        }
        
        .compact-input {
            padding: 0.75rem 1rem;
        }
        
        .compact-label {
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }
        
        .compact-spacing {
            gap: 1rem;
        }
    </style>
</head>
<body class="min-h-screen gradient-bg overflow-hidden">
    <!-- Background Elements -->
    <div class="absolute inset-0 overflow-hidden">
        <div class="absolute top-20 left-10 floating">
            <i class="fas fa-user-plus text-4xl text-white/20"></i>
        </div>
        <div class="absolute top-40 right-20 floating" style="animation-delay: 1s;">
            <i class="fas fa-shield-alt text-3xl text-white/20"></i>
        </div>
        <div class="absolute bottom-40 left-20 floating" style="animation-delay: 2s;">
            <i class="fas fa-handshake text-3xl text-white/20"></i>
        </div>
        <div class="absolute top-1/2 right-10 floating" style="animation-delay: 1.5s;">
            <i class="fas fa-star text-2xl text-white/20"></i>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="relative z-10 p-6">
        <div class="max-w-7xl mx-auto">
            <div class="flex items-center justify-between">
                <a href="index.php" class="flex items-center space-x-2 text-white hover:text-gray-200 transition-colors duration-200">
                    <i class="fas fa-exchange-alt text-2xl"></i>
                    <span class="text-xl font-bold">RentXChange</span>
                </a>
                <a href="login.php" class="text-white hover:text-gray-200 transition-colors duration-200">
                    Already have an account? <span class="font-semibold">Sign In</span>
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="relative z-10 flex items-center justify-center min-h-screen px-4 py-2">
        <div class="w-full max-w-4xl">
            <!-- Register Form -->
            <div class="glass-effect rounded-2xl p-6 shadow-2xl form-slide-in compact-form" data-aos="fade-up" data-aos-duration="1000">
                <div class="form-content">
                    <div class="text-center mb-6">
                        <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-user-plus text-2xl text-white"></i>
                        </div>
                        <h1 class="text-2xl font-bold text-white mb-1">Join RentXChange</h1>
                        <p class="text-white/80 text-sm">Create your account and start earning</p>
                    </div>

                <?php if (isset($_GET['error'])): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6 animate__animated animate__shakeX">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['message'])): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6 animate__animated animate__fadeIn">
                        <i class="fas fa-check-circle mr-2"></i>
                        <?php echo htmlspecialchars($_GET['message']); ?>
                    </div>
                <?php endif; ?>

                <form action="auth/process-register.php" method="POST" id="registerForm" class="form-grid compact-spacing">
                    <input type="hidden" name="csrf_token" value="<?php echo SessionManager::getCSRFToken(); ?>">
                    
                    <!-- Name Field -->
                    <div class="form-half-width">
                        <label for="name" class="block compact-label font-medium text-white/90">
                            <i class="fas fa-user mr-2"></i>Full Name
                        </label>
                        <div class="relative">
                            <input type="text" 
                                   id="name" 
                                   name="name" 
                                   required 
                                   class="w-full compact-input bg-white/10 border border-white/20 rounded-lg text-white placeholder-white/60 focus:outline-none focus:border-white/40 input-focus"
                                   placeholder="Enter your full name"
                                   autocomplete="name">
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                <i class="fas fa-user text-white/40"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Email Field -->
                    <div class="form-half-width">
                        <label for="email" class="block compact-label font-medium text-white/90">
                            <i class="fas fa-envelope mr-2"></i>Email Address
                        </label>
                        <div class="relative">
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   required 
                                   class="w-full compact-input bg-white/10 border border-white/20 rounded-lg text-white placeholder-white/60 focus:outline-none focus:border-white/40 input-focus"
                                   placeholder="Enter your email"
                                   autocomplete="email">
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                <i class="fas fa-envelope text-white/40"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Phone Field -->
                    <div class="form-half-width">
                        <label for="phone" class="block compact-label font-medium text-white/90">
                            <i class="fas fa-phone mr-2"></i>Phone Number
                        </label>
                        <div class="relative">
                            <input type="tel" 
                                   id="phone" 
                                   name="phone" 
                                   required 
                                   class="w-full compact-input bg-white/10 border border-white/20 rounded-lg text-white placeholder-white/60 focus:outline-none focus:border-white/40 input-focus"
                                   placeholder="Enter your phone number"
                                   autocomplete="tel">
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                <i class="fas fa-phone text-white/40"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div class="form-half-width">
                        <label for="password" class="block compact-label font-medium text-white/90">
                            <i class="fas fa-lock mr-2"></i>Password
                        </label>
                        <div class="relative">
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   required 
                                   class="w-full compact-input bg-white/10 border border-white/20 rounded-lg text-white placeholder-white/60 focus:outline-none focus:border-white/40 input-focus"
                                   placeholder="Create a strong password"
                                   autocomplete="new-password">
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                <button type="button" id="togglePassword" class="text-white/40 hover:text-white/60 transition-colors duration-200">
                                    <i class="fas fa-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                        </div>
                        <!-- Password Strength Indicator -->
                        <div class="mt-1">
                            <div class="h-1.5 bg-gray-200 rounded-full overflow-hidden">
                                <div id="passwordStrength" class="h-full password-strength transition-all duration-300"></div>
                            </div>
                            <p id="strengthText" class="text-xs text-white/60 mt-0.5">Password strength</p>
                        </div>
                    </div>

                    <!-- Confirm Password Field -->
                    <div class="form-half-width">
                        <label for="confirm-password" class="block compact-label font-medium text-white/90">
                            <i class="fas fa-lock mr-2"></i>Confirm Password
                        </label>
                        <div class="relative">
                            <input type="password" 
                                   id="confirm-password" 
                                   name="confirm-password" 
                                   required 
                                   class="w-full compact-input bg-white/10 border border-white/20 rounded-lg text-white placeholder-white/60 focus:outline-none focus:border-white/40 input-focus"
                                   placeholder="Confirm your password"
                                   autocomplete="new-password">
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                <i class="fas fa-lock text-white/40"></i>
                            </div>
                        </div>
                        <div id="passwordMatch" class="text-xs text-white/60 mt-0.5"></div>
                    </div>

                    <!-- Terms and Conditions -->
                    <div class="form-full-width flex items-start space-x-3">
                        <input type="checkbox" 
                               id="terms" 
                               name="terms" 
                               required 
                               class="mt-1 rounded border-white/20 bg-white/10 text-purple-600 focus:ring-purple-500">
                        <label for="terms" class="text-xs text-white/80">
                            I agree to the 
                            <a href="#" class="text-white font-semibold hover:text-gray-200 transition-colors duration-200">Terms of Service</a> 
                            and 
                            <a href="#" class="text-white font-semibold hover:text-gray-200 transition-colors duration-200">Privacy Policy</a>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <div class="form-full-width">
                        <button type="submit" 
                                class="w-full bg-white text-purple-600 py-3 px-6 rounded-lg font-semibold hover:bg-gray-100 transition-all duration-300 transform hover:scale-105 shadow-lg">
                            <i class="fas fa-user-plus mr-2"></i>
                            Create Account
                        </button>
                    </div>
                </form>

                <!-- Divider -->
                <div class="my-4 flex items-center">
                    <div class="flex-1 border-t border-white/20"></div>
                    <span class="px-4 text-white/60 text-xs">or</span>
                    <div class="flex-1 border-t border-white/20"></div>
                </div>

                <!-- Social Register Buttons -->
                <div class="grid grid-cols-2 gap-3">
                    <button class="bg-blue-600 text-white py-2 px-4 rounded-lg font-semibold hover:bg-blue-700 transition-all duration-300 transform hover:scale-105 text-sm">
                        <i class="fab fa-facebook-f mr-1"></i>
                        Facebook
                    </button>
                    <button class="bg-red-600 text-white py-2 px-4 rounded-lg font-semibold hover:bg-red-700 transition-all duration-300 transform hover:scale-105 text-sm">
                        <i class="fab fa-google mr-1"></i>
                        Google
                    </button>
                </div>

                <!-- Sign In Link -->
                <div class="text-center mt-4">
                    <p class="text-white/80 text-sm">
                        Already have an account? 
                        <a href="login.php" class="text-white font-semibold hover:text-gray-200 transition-colors duration-200">
                            Sign in here
                        </a>
                    </p>
                </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100
        });

        // Password toggle
        document.getElementById('togglePassword').addEventListener('click', function() {
            const password = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (password.type === 'password') {
                password.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                password.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        });

        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrength');
            const strengthText = document.getElementById('strengthText');
            
            let strength = 0;
            let feedback = '';
            
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            switch (strength) {
                case 0:
                case 1:
                    strengthBar.className = 'h-full password-strength strength-weak';
                    feedback = 'Very weak';
                    break;
                case 2:
                    strengthBar.className = 'h-full password-strength strength-weak';
                    feedback = 'Weak';
                    break;
                case 3:
                    strengthBar.className = 'h-full password-strength strength-medium';
                    feedback = 'Medium';
                    break;
                case 4:
                    strengthBar.className = 'h-full password-strength strength-strong';
                    feedback = 'Strong';
                    break;
                case 5:
                    strengthBar.className = 'h-full password-strength strength-very-strong';
                    feedback = 'Very strong';
                    break;
            }
            
            strengthText.textContent = `Password strength: ${feedback}`;
        });

        // Password confirmation checker
        document.getElementById('confirm-password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            const matchDiv = document.getElementById('passwordMatch');
            
            if (confirmPassword === '') {
                matchDiv.textContent = '';
                matchDiv.className = 'text-xs text-white/60 mt-1';
            } else if (password === confirmPassword) {
                matchDiv.textContent = '✓ Passwords match';
                matchDiv.className = 'text-xs text-green-400 mt-1';
            } else {
                matchDiv.textContent = '✗ Passwords do not match';
                matchDiv.className = 'text-xs text-red-400 mt-1';
            }
        });

        // Form submission with success popup
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Password Mismatch',
                    text: 'Passwords do not match. Please try again.',
                    confirmButtonColor: '#dc2626',
                    confirmButtonText: 'OK'
                });
                return;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating Account...';
            submitBtn.disabled = true;
        });

        // Check for success message in URL
        const urlParams = new URLSearchParams(window.location.search);
        const message = urlParams.get('message');
        const error = urlParams.get('error');

        if (message) {
            Swal.fire({
                icon: 'success',
                title: 'Account Created Successfully!',
                text: message,
                confirmButtonColor: '#667eea',
                confirmButtonText: 'Continue',
                showClass: {
                    popup: 'animate__animated animate__fadeInDown'
                },
                hideClass: {
                    popup: 'animate__animated animate__fadeOutUp'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'index.php';
                }
            });
        }

        if (error) {
            Swal.fire({
                icon: 'error',
                title: 'Registration Failed',
                text: error,
                confirmButtonColor: '#dc2626',
                confirmButtonText: 'Try Again',
                showClass: {
                    popup: 'animate__animated animate__shakeX'
                }
            });
        }

        // Add floating animation to form elements
        document.querySelectorAll('.input-focus').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html> 