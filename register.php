<?php
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Your Brand - Egyptian Brands Platform</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 3px;
            transition: all 0.3s;
        }
        .strength-weak {
            background: #dc3545;
            width: 33%;
        }
        .strength-medium {
            background: #ffc107;
            width: 66%;
        }
        .strength-strong {
            background: #198754;
            width: 100%;
        }
        .upload-area {
            border: 2px dashed #198754;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            background: #f8f9fa;
            cursor: pointer;
            transition: all 0.3s;
        }
        .upload-area:hover {
            background: #e8f5e9;
            border-color: #146c43;
        }
        .upload-area i {
            font-size: 2rem;
            color: #198754;
        }
        .image-preview {
            max-width: 100%;
            max-height: 150px;
            border-radius: 10px;
            margin-top: 10px;
        }
        .benefit-card {
            transition: all 0.3s;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .benefit-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .info-box {
            background: #e8f5e9;
            border-left: 4px solid #198754;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .info-box i {
            color: #198754;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.html">
            <img src="assets/images/egypt-flag.png" alt="Egypt" width="30" height="20" class="d-inline-block align-text-top">
            Egyptian Brands
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarMain">
            <form class="d-flex mx-auto" style="width: 400px;" action="brands.php" method="GET">
                <div class="input-group">
                    <input class="form-control" type="search" name="search" placeholder="Search products or brands...">
                    <button class="btn btn-outline-success" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
            
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="brands.php">Browse Brands</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="register.php">Become a Partner</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="login.php">
                        <i class="fas fa-user"></i> Login
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin-login.php">
                        <i class="fas fa-crown"></i> Admin
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Registration Form -->
<section class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <!-- Info Box -->
            <div class="info-box">
                <i class="fas fa-info-circle fa-2x float-start me-3"></i>
                <div>
                    <h5 class="mb-1">Registration Process</h5>
                    <p class="mb-0">After registration, your brand will be reviewed by our team. You'll receive an email once approved. This usually takes 24-48 hours.</p>
                </div>
            </div>
            
            <div class="card shadow">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0"><i class="fas fa-store me-2"></i> Register Your Brand</h4>
                </div>
                <div class="card-body p-4">
                    
                    <?php if(isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if(isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form action="api/register_brand.php" method="POST" enctype="multipart/form-data" id="registerForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="brandName" class="form-label">Brand Name *</label>
                                <input type="text" class="form-control" id="brandName" name="name" required maxlength="100">
                                <small class="text-muted">Maximum 100 characters</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="brandEmail" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="brandEmail" name="email" required>
                                <small class="text-muted">We'll send confirmation to this email</small>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="brandPassword" class="form-label">Password *</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="brandPassword" name="password" required minlength="8">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('brandPassword', this)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="password-strength" id="passwordStrength"></div>
                                <small class="text-muted">Minimum 8 characters with letters and numbers</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="brandConfirmPassword" class="form-label">Confirm Password *</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="brandConfirmPassword" name="confirm_password" required>
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('brandConfirmPassword', this)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div id="passwordMatch" class="small"></div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="brandDescription" class="form-label">Brand Description *</label>
                            <textarea class="form-control" id="brandDescription" name="description" rows="4" required maxlength="1000"></textarea>
                            <small class="text-muted">
                                <span id="charCount">0</span>/1000 characters - Tell customers about your brand history, products, and values
                            </small>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="brandCategory" class="form-label">Category *</label>
                                <select class="form-select" id="brandCategory" name="category" required>
                                    <option value="">Select Category</option>
                                    <option value="Fashion">Fashion</option>
                                    <option value="Furniture">Furniture</option>
                                    <option value="Electronics">Electronics</option>
                                    <option value="Handmade">Handmade</option>
                                    <option value="Food">Food</option>
                                    <option value="Accessories">Accessories</option>
                                    <option value="Beauty">Beauty & Cosmetics</option>
                                    <option value="Home">Home & Living</option>
                                    <option value="Sports">Sports & Outdoors</option>
                                    <option value="Books">Books & Stationery</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="brandLocation" class="form-label">Location (City/Governorate) *</label>
                                <select class="form-select" id="brandLocation" name="location" required>
                                    <option value="">Select Location</option>
                                    <option value="Cairo">Cairo</option>
                                    <option value="Alexandria">Alexandria</option>
                                    <option value="Giza">Giza</option>
                                    <option value="Damietta">Damietta</option>
                                    <option value="Mansoura">Mansoura</option>
                                    <option value="Tanta">Tanta</option>
                                    <option value="Asyut">Asyut</option>
                                    <option value="Luxor">Luxor</option>
                                    <option value="Aswan">Aswan</option>
                                    <option value="Port Said">Port Said</option>
                                    <option value="Suez">Suez</option>
                                    <option value="Ismailia">Ismailia</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="brandPhone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="brandPhone" name="phone" placeholder="01234567890">
                                <small class="text-muted">Optional but recommended for customers</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="brandWebsite" class="form-label">Website URL</label>
                                <input type="url" class="form-control" id="brandWebsite" name="website_url" placeholder="https://example.com">
                                <small class="text-muted">Optional</small>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="brandWhatsapp" class="form-label">WhatsApp Number</label>
                                <input type="tel" class="form-control" id="brandWhatsapp" name="whatsapp_number" placeholder="01234567890">
                                <small class="text-muted">For quick customer communication</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="establishedYear" class="form-label">Established Year</label>
                                <select class="form-select" id="establishedYear" name="established_year">
                                    <option value="">Select Year</option>
                                    <?php for($year = date('Y'); $year >= 1900; $year--): ?>
                                    <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Social Media Links (Optional)</label>
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fab fa-facebook text-primary"></i></span>
                                        <input type="url" class="form-control" name="facebook_url" placeholder="Facebook URL">
                                    </div>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fab fa-instagram text-danger"></i></span>
                                        <input type="url" class="form-control" name="instagram_url" placeholder="Instagram URL">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="brandLogo" class="form-label">Brand Logo</label>
                            <div class="upload-area" id="uploadArea">
                                <input type="file" class="d-none" id="brandLogo" name="logo" accept="image/*">
                                <i class="fas fa-cloud-upload-alt mb-2"></i>
                                <p class="mb-1">Click or drag logo to upload</p>
                                <small class="text-muted">Max size: 2MB. Recommended: Square image (500x500px)</small>
                            </div>
                            <div id="imagePreviewContainer"></div>
                        </div>
                        
                        <hr>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="termsAgree" required>
                            <label class="form-check-label" for="termsAgree">
                                I agree to the <a href="terms.php" target="_blank">Terms and Conditions</a> and <a href="privacy.php" target="_blank">Privacy Policy</a>
                            </label>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="marketingEmails" name="marketing_emails" checked>
                            <label class="form-check-label" for="marketingEmails">
                                I want to receive updates and marketing emails
                            </label>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg" id="submitBtn">
                                <span class="spinner-border spinner-border-sm d-none me-2" id="loadingSpinner"></span>
                                <span id="btnText"><i class="fas fa-user-plus me-2"></i> Register Brand</span>
                            </button>
                        </div>
                        
                        <div class="text-center mt-3">
                            <p class="mb-0">Already have an account? <a href="login.php" class="text-success">Login here</a></p>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Benefits Section -->
            <div class="row mt-4">
                <div class="col-md-4 mb-3">
                    <div class="card benefit-card text-center h-100">
                        <div class="card-body">
                            <i class="fas fa-chart-line fa-3x text-success mb-3"></i>
                            <h5>Analytics Dashboard</h5>
                            <p class="text-muted">Track views, clicks, and performance in real-time</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card benefit-card text-center h-100">
                        <div class="card-body">
                            <i class="fas fa-eye fa-3x text-success mb-3"></i>
                            <h5>More Visibility</h5>
                            <p class="text-muted">Get discovered by thousands of customers daily</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card benefit-card text-center h-100">
                        <div class="card-body">
                            <i class="fas fa-bolt fa-3x text-success mb-3"></i>
                            <h5>Free to Join</h5>
                            <p class="text-muted">No registration fees, start growing today!</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Additional Info -->
            <div class="alert alert-info mt-4">
                <i class="fas fa-clock me-2"></i>
                <strong>Note:</strong> All brand registrations are reviewed by our team before going live. You'll receive an email confirmation once approved.
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="footer mt-5">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4">
                <h5>Egyptian Brands Platform</h5>
                <p>Connecting you with the best Egyptian products and brands across the country.</p>
            </div>
            <div class="col-md-2 mb-4">
                <h5>Quick Links</h5>
                <ul class="list-unstyled">
                    <li><a href="index.html">Home</a></li>
                    <li><a href="brands.php">Brands</a></li>
                    <li><a href="products.php">Products</a></li>
                </ul>
            </div>
            <div class="col-md-3 mb-4">
                <h5>For Brands</h5>
                <ul class="list-unstyled">
                    <li><a href="register.php">Become a Partner</a></li>
                    <li><a href="login.php">Brand Login</a></li>
                    <li><a href="dashboard.php">Dashboard</a></li>
                </ul>
            </div>
            <div class="col-md-3 mb-4">
                <h5>Contact Us</h5>
                <ul class="list-unstyled">
                    <li><i class="fas fa-phone me-2"></i> +20 123 456 7890</li>
                    <li><i class="fas fa-envelope me-2"></i> info@egyptianbrands.com</li>
                </ul>
            </div>
        </div>
        <hr class="bg-light">
        <div class="text-center">
            <p class="mb-0">&copy; 2024 Egyptian Brands Platform. All rights reserved. 🇪🇬</p>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>

<script>
// Toggle password visibility
function togglePassword(inputId, button) {
    const input = document.getElementById(inputId);
    const icon = button.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Password strength checker
document.getElementById('brandPassword').addEventListener('input', function() {
    const password = this.value;
    const strengthBar = document.getElementById('passwordStrength');
    
    // Calculate strength
    let strength = 0;
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]+/)) strength++;
    if (password.match(/[A-Z]+/)) strength++;
    if (password.match(/[0-9]+/)) strength++;
    if (password.match(/[$@#&!]+/)) strength++;
    
    // Update bar
    strengthBar.className = 'password-strength';
    if (strength <= 2) {
        strengthBar.classList.add('strength-weak');
    } else if (strength <= 4) {
        strengthBar.classList.add('strength-medium');
    } else {
        strengthBar.classList.add('strength-strong');
    }
});

// Password match checker
document.getElementById('brandConfirmPassword').addEventListener('input', function() {
    const password = document.getElementById('brandPassword').value;
    const confirm = this.value;
    const matchDiv = document.getElementById('passwordMatch');
    
    if (password === confirm) {
        matchDiv.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Passwords match</span>';
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        matchDiv.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle"></i> Passwords do not match</span>';
        this.classList.remove('is-valid');
        this.classList.add('is-invalid');
    }
});

// Character counter for description
document.getElementById('brandDescription').addEventListener('input', function() {
    const count = this.value.length;
    document.getElementById('charCount').textContent = count;
    
    if (count > 900) {
        document.getElementById('charCount').classList.add('text-warning');
    } else {
        document.getElementById('charCount').classList.remove('text-warning');
    }
});

// Image upload handling
document.getElementById('uploadArea').addEventListener('click', function() {
    document.getElementById('brandLogo').click();
});

document.getElementById('brandLogo').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        // Check file size
        if (file.size > 2 * 1024 * 1024) {
            alert('File size too large. Maximum size is 2MB.');
            this.value = '';
            return;
        }
        
        // Check file type
        const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            alert('Invalid file type. Please upload an image file.');
            this.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewContainer = document.getElementById('imagePreviewContainer');
            previewContainer.innerHTML = `
                <div class="position-relative">
                    <img src="${e.target.result}" class="image-preview" alt="Preview">
                    <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0" onclick="removeImage()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
        }
        reader.readAsDataURL(file);
    }
});

function removeImage() {
    document.getElementById('brandLogo').value = '';
    document.getElementById('imagePreviewContainer').innerHTML = '';
}

// Form submission
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const password = document.getElementById('brandPassword').value;
    const confirm = document.getElementById('brandConfirmPassword').value;
    const terms = document.getElementById('termsAgree').checked;
    
    if (password !== confirm) {
        e.preventDefault();
        alert('Passwords do not match!');
        return;
    }
    
    if (!terms) {
        e.preventDefault();
        alert('Please agree to the Terms and Conditions');
        return;
    }
    
    // Show loading
    document.getElementById('submitBtn').disabled = true;
    document.getElementById('loadingSpinner').classList.remove('d-none');
    document.getElementById('btnText').innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Registering...';
});

// Drag and drop
const uploadArea = document.getElementById('uploadArea');
['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
    uploadArea.addEventListener(eventName, preventDefaults, false);
});

function preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
}

['dragenter', 'dragover'].forEach(eventName => {
    uploadArea.addEventListener(eventName, highlight, false);
});

['dragleave', 'drop'].forEach(eventName => {
    uploadArea.addEventListener(eventName, unhighlight, false);
});

function highlight() {
    uploadArea.classList.add('bg-light');
}

function unhighlight() {
    uploadArea.classList.remove('bg-light');
}

uploadArea.addEventListener('drop', handleDrop, false);

function handleDrop(e) {
    const dt = e.dataTransfer;
    const files = dt.files;
    document.getElementById('brandLogo').files = files;
    
    // Trigger change event
    const event = new Event('change', { bubbles: true });
    document.getElementById('brandLogo').dispatchEvent(event);
}
</script>

</body>
</html>