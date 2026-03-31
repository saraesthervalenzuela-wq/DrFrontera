<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Appointments Widget for WordPress - Complete Guide</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2c5282;
            --secondary: #3182ce;
            --accent: #00bcd4;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 4rem 0;
        }
        
        .feature-card {
            border: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            height: 100%;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .feature-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            margin-bottom: 1rem;
        }
        
        .code-block {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
            position: relative;
        }
        
        .copy-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--primary);
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
        }
        
        .copy-btn:hover {
            background: var(--secondary);
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 1rem;
            flex-shrink: 0;
        }
        
        .demo-section {
            background: #f8f9fa;
            padding: 3rem 0;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #2a4e7c, #2c7a9f);
        }
        
        pre {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .wp-step {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .wp-step-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 1rem;
            font-weight: 600;
        }
        
        .wp-step-body {
            padding: 1.5rem;
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-4 fw-bold mb-4">Medical Appointments Widget for WordPress</h1>
                    <p class="lead mb-4">
                        Easily integrate a medical appointment scheduling system into your WordPress website. 
                        Complete step-by-step guide.
                    </p>
                    <div class="d-flex gap-3">
                        <a href="#demo" class="btn btn-light btn-lg">
                            <i class="fas fa-play me-2"></i>View Demo
                        </a>
                        <a href="#wordpress-guide" class="btn btn-outline-light btn-lg">
                            <i class="fab fa-wordpress me-2"></i>WordPress Guide
                        </a>
                    </div>
                </div>
                <div class="col-lg-4 text-center">
                    <div class="bg-white rounded-3 p-4 shadow-lg">
                        <i class="fab fa-wordpress fa-4x text-primary mb-3"></i>
                        <h5>WordPress Compatible</h5>
                        <p class="text-muted mb-0">Easy integration with any theme</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-lg-8 mx-auto">
                    <h2 class="fw-bold mb-4">Key Features</h2>
                    <p class="lead text-muted">
                        A complete and easy-to-integrate widget for medical appointment management
                    </p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon mx-auto">
                                <i class="fab fa-wordpress"></i>
                            </div>
                            <h5>WordPress Ready</h5>
                            <p class="text-muted">Direct integration with shortcodes and widgets</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon mx-auto">
                                <i class="fas fa-mobile-alt"></i>
                            </div>
                            <h5>Responsive</h5>
                            <p class="text-muted">Perfectly adapts to mobile and tablets</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon mx-auto">
                                <i class="fas fa-clock"></i>
                            </div>
                            <h5>Real-Time</h5>
                            <p class="text-muted">Automatically updated schedules</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon mx-auto">
                                <i class="fas fa-palette"></i>
                            </div>
                            <h5>Customizable</h5>
                            <p class="text-muted">Colors and texts adaptable to your brand</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Demo Section -->
    <section id="demo" class="demo-section">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-lg-8 mx-auto">
                    <h2 class="fw-bold mb-4">Widget Demo</h2>
                    <p class="lead text-muted">
                        This is how the widget will look on your website
                    </p>
                </div>
            </div>
            
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="bg-white rounded-3 p-4 shadow">
                        <h5 class="mb-4 text-center">Live Widget Demo</h5>
                        
                        <iframe 
                            src="https://doctorfrontera.com/widget/widget_en.php?medico_id=1&mode=iframe&button_text=View%20Functional%20Demo"
                            width="100%" 
                            height="80"
                            frameborder="0"
                            style="border-radius: 8px; border: none;">
                        </iframe>
                        
                        <div class="mt-3 text-center">
                            <a href="https://doctorfrontera.com/widget/widget_en.php?medico_id=1&mode=full" 
                               target="_blank" 
                               class="btn btn-outline-primary btn-sm me-2">
                                <i class="fas fa-external-link-alt me-1"></i>
                                Full Demo
                            </a>
                            <a href="https://doctorfrontera.com/widget/widget_en.php?medico_id=2&mode=full&theme_color=%23FF5722" 
                               target="_blank" 
                               class="btn btn-outline-success btn-sm">
                                <i class="fas fa-palette me-1"></i>
                                Demo with Colors
                            </a>
                        </div>
                        
                        <p class="text-muted mt-3 text-center small">
                            * Real functional demo. Try the complete appointment booking form.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- WordPress Installation Guide -->
    <section id="wordpress-guide" class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-10 mx-auto">
                    <h2 class="fw-bold mb-5 text-center">
                        <i class="fab fa-wordpress me-3"></i>
                        Complete WordPress Guide
                    </h2>
                    
                    <!-- Step 1 -->
                    <div class="wp-step">
                        <div class="wp-step-header">
                            <div class="d-flex align-items-center">
                                <div class="step-number me-3">1</div>
                                <h4 class="mb-0">Get Your Doctor ID</h4>
                            </div>
                        </div>
                        <div class="wp-step-body">
                            <p>Before installing the widget, you need to obtain your unique doctor ID from your medical management system.</p>
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Where to find your ID?</strong>
                                <ol class="mb-0 mt-2">
                                    <li>Log into your medical admin panel</li>
                                    <li>Go to "My Profile" or "Personal Information"</li>
                                    <li>Look for the "Doctor ID" or "User ID" field</li>
                                    <li>Note this number (example: 123, 456, etc.)</li>
                                </ol>
                            </div>
                            
                            <p><strong>Example:</strong> If your ID is <code>123</code>, you'll use it in all following steps.</p>
                        </div>
                    </div>

                    <!-- Step 2 -->
                    <div class="wp-step">
                        <div class="wp-step-header">
                            <div class="d-flex align-items-center">
                                <div class="step-number me-3">2</div>
                                <h4 class="mb-0">Method 1: HTML Widget (Recommended)</h4>
                            </div>
                        </div>
                        <div class="wp-step-body">
                            <h5>2.1 Using Custom HTML Block</h5>
                            <p>In your WordPress page editor:</p>
                            
                            <ol>
                                <li>Add a <strong>"Custom HTML"</strong> block</li>
                                <li>Paste this code:</li>
                            </ol>

                            <div class="code-block">
                                <button class="copy-btn" onclick="copyCode('html-widget')">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                                <pre><code id="html-widget" class="language-html">&lt;!-- Basic Widget --&gt;
&lt;style&gt;
.wp-block-html {
    max-width: none !important;
    width: 100vw !important;
    position: relative !important;
    left: 50% !important;
    right: 50% !important;
    margin-left: -50vw !important;
    margin-right: -50vw !important;
    padding: 20px 15px !important;
    box-sizing: border-box !important;
}

.widget-citas-fullwidth {
    max-width: 100% !important;
    width: 100% !important;
    margin: 0 auto !important;
    padding: 0 10px !important;
}

.widget-citas-fullwidth iframe {
    width: 100% !important;
    min-height: 750px !important;
    border: none !important;
    border-radius: 20px !important;
}
&lt;/style&gt;

&lt;div class="widget-citas-fullwidth"&gt;
    &lt;iframe 
        src="https://YOUR-DOMAIN.com/widget/widget_en.php?medico_id=123&amp;mode=full&amp;theme_color=%2309477D"
        width="100%" 
        height="750"
        frameborder="0"
        title="Medical Appointment"&gt;
    &lt;/iframe&gt;
&lt;/div&gt;</code></pre>
                            </div>

                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Important:</strong> Replace <code>YOUR-DOMAIN.com</code> with your actual domain and <code>medico_id=123</code> with your doctor ID.
                            </div>

                            <h5>2.2 Color Customization</h5>
                            <p>To choose custom colors:</p>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>1. Get color code</h6>
                                    <ul>
                                        <li>Go to: <a href="https://htmlcolorcodes.com/color-picker/" target="_blank">htmlcolorcodes.com</a></li>
                                        <li>Select your color</li>
                                        <li>Copy the code (e.g., #4CAF50)</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>2. Convert for URL</h6>
                                    <ul>
                                        <li><code>#4CAF50</code> → <code>%234CAF50</code></li>
                                        <li><code>#FF5722</code> → <code>%23FF5722</code></li>
                                        <li>Replace <code>#</code> with <code>%23</code></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3 -->
                    <div class="wp-step">
                        <div class="wp-step-header">
                            <div class="d-flex align-items-center">
                                <div class="step-number me-3">3</div>
                                <h4 class="mb-0">Add Custom CSS</h4>
                            </div>
                        </div>
                        <div class="wp-step-body">
                            <h5>Go to: Appearance → Customize → Additional CSS</h5>
                            <p>Paste this CSS code:</p>

                            <div class="code-block">
                                <button class="copy-btn" onclick="copyCode('custom-css')">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                                <pre><code id="custom-css" class="language-css">/* Medical Appointments Widget - Full Width */

.page-id-XXX header,
.page-id-XXX .site-header {
    max-width: 1200px !important;
    margin: 0 auto !important;
}

.page-id-XXX .entry-content .wp-block-html {
    max-width: none !important;
    width: 100vw !important;
    position: relative !important;
    left: 50% !important;
    margin-left: -50vw !important;
    margin-right: -50vw !important;
    padding: 20px 15px !important;
}

.widget-citas-fullwidth {
    max-width: 100% !important;
    width: 100% !important;
    margin: 0 auto !important;
}

.widget-citas-fullwidth iframe {
    width: 100% !important;
    min-height: 750px !important;
    border: none !important;
    border-radius: 20px !important;
}

@media (max-width: 768px) {
    .widget-citas-fullwidth iframe {
        min-height: 900px !important;
    }
}</code></pre>
                            </div>

                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Find your page ID:</strong>
                                <ol class="mb-0 mt-2">
                                    <li>Go to Pages → All Pages</li>
                                    <li>Hover over your appointment page</li>
                                    <li>Look at the URL at the bottom: <code>post=XXX</code></li>
                                    <li>Replace <code>.page-id-XXX</code> with your actual ID (e.g., <code>.page-id-338</code>)</li>
                                </ol>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4 -->
                    <div class="wp-step">
                        <div class="wp-step-header">
                            <div class="d-flex align-items-center">
                                <div class="step-number me-3">4</div>
                                <h4 class="mb-0">Available Parameters</h4>
                            </div>
                        </div>
                        <div class="wp-step-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Parameter</th>
                                            <th>Description</th>
                                            <th>Example</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><code>medico_id</code></td>
                                            <td>Unique doctor ID (required)</td>
                                            <td>123</td>
                                        </tr>
                                        <tr>
                                            <td><code>mode</code></td>
                                            <td>Display mode</td>
                                            <td>iframe, button, full</td>
                                        </tr>
                                        <tr>
                                            <td><code>button_text</code></td>
                                            <td>Button text</td>
                                            <td>Book Appointment</td>
                                        </tr>
                                        <tr>
                                            <td><code>theme_color</code></td>
                                            <td>Primary color (hex)</td>
                                            <td>#FF5722</td>
                                        </tr>
                                        <tr>
                                            <td><code>height</code></td>
                                            <td>Iframe height</td>
                                            <td>750</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <h5>Usage Examples</h5>
                            <div class="code-block">
                                <button class="copy-btn" onclick="copyCode('examples')">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                                <pre><code id="examples" class="language-html">&lt;!-- Basic button --&gt;
&lt;iframe src="https://YOUR-DOMAIN.com/widget/widget_en.php?medico_id=123&amp;mode=iframe" width="100%" height="80"&gt;&lt;/iframe&gt;

&lt;!-- With custom colors --&gt;
&lt;iframe src="https://YOUR-DOMAIN.com/widget/widget_en.php?medico_id=123&amp;mode=iframe&amp;theme_color=%23FF5722" width="100%" height="80"&gt;&lt;/iframe&gt;

&lt;!-- Centered and custom --&gt;
&lt;div style="max-width: 300px; margin: 0 auto;"&gt;
    &lt;iframe src="https://YOUR-DOMAIN.com/widget/widget_en.php?medico_id=123&amp;mode=iframe&amp;theme_color=%232E7D32&amp;button_text=Book%20Now" width="100%" height="60"&gt;&lt;/iframe&gt;
&lt;/div&gt;</code></pre>
                            </div>
                        </div>
                    </div>

                    <!-- Step 5 -->
                    <div class="wp-step">
                        <div class="wp-step-header">
                            <div class="d-flex align-items-center">
                                <div class="step-number me-3">5</div>
                                <h4 class="mb-0">Troubleshooting</h4>
                            </div>
                        </div>
                        <div class="wp-step-body">
                            <div class="accordion" id="troubleshootingAccordion">
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#problem1">
                                            Widget doesn't appear on my page
                                        </button>
                                    </h2>
                                    <div id="problem1" class="accordion-collapse collapse show">
                                        <div class="accordion-body">
                                            <strong>Possible causes:</strong>
                                            <ul>
                                                <li>Incorrect doctor ID</li>
                                                <li>Wrong domain URL</li>
                                                <li>Theme CSS conflicts</li>
                                            </ul>
                                            <strong>Solutions:</strong>
                                            <ul>
                                                <li>Verify your doctor ID is correct</li>
                                                <li>Check that you replaced YOUR-DOMAIN.com with your actual domain</li>
                                                <li>Try accessing the widget URL directly in your browser</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#problem2">
                                            Widget shows an error
                                        </button>
                                    </h2>
                                    <div id="problem2" class="accordion-collapse collapse">
                                        <div class="accordion-body">
                                            <strong>Possible causes:</strong>
                                            <ul>
                                                <li>Incorrect domain URL</li>
                                                <li>Appointment system not working</li>
                                                <li>Connectivity issues</li>
                                            </ul>
                                            <strong>Solutions:</strong>
                                            <ul>
                                                <li>Check that the widget file (widget_en.php) is uploaded to your server</li>
                                                <li>Try accessing the URL directly</li>
                                                <li>Contact your appointment system administrator</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <h2 class="fw-bold mb-5 text-center">Frequently Asked Questions</h2>
                    
                    <div class="accordion" id="faqAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                    Do I need technical knowledge to install it?
                                </button>
                            </h2>
                            <div id="faq1" class="accordion-collapse collapse show">
                                <div class="accordion-body">
                                    No advanced knowledge needed. If you can access the WordPress editor and copy/paste code, you can install the widget.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    Does it work with any WordPress theme?
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse">
                                <div class="accordion-body">
                                    Yes, the widget is designed to work with any WordPress theme. It uses standard technology (iframes) that is compatible with all modern themes.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    Can I use multiple widgets for different doctors?
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse">
                                <div class="accordion-body">
                                    Absolutely. You can create multiple instances with different <code>medico_id</code> on the same page or different pages.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-core.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/plugins/autoloader/prism-autoloader.min.js"></script>
    
    <script>
        function copyCode(elementId) {
            const element = document.getElementById(elementId);
            const text = element.textContent;
            
            navigator.clipboard.writeText(text).then(() => {
                const btn = event.target.closest('.copy-btn');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i> Copied';
                btn.style.background = '#28a745';
                
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.style.background = '';
                }, 2000);
            }).catch(() => {
                const textArea = document.createElement('textarea');
                textArea.value = text;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                
                const btn = event.target.closest('.copy-btn');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i> Copied';
                btn.style.background = '#28a745';
                
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.style.background = '';
                }, 2000);
            });
        }
        
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>