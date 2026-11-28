<?php
// student/faq.php
$page_title = "FAQ Center";
$breadcrumb_active = "FAQ Center";

require_once 'includes/header.php';

try {
    $stmt = $pdo->query("SELECT * FROM faq ORDER BY category ASC, id ASC");
    $faqs = $stmt->fetchAll();
} catch (PDOException $e) {
    $faqs = [];
}

// Group FAQs by category
$categories = [];
foreach ($faqs as $faq) {
    $categories[$faq['category']][] = $faq;
}
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="glass-card p-4">
            <h2 class="mb-2"><i class="fas fa-circle-question text-teal me-2" style="color: #0F766E;"></i>FAQ Center</h2>
            <p class="text-secondary mb-3">Browse common answers or search categories in real-time.</p>
            
            <!-- Dynamic search input -->
            <div class="input-group" style="max-width: 500px;">
                <span class="input-group-text bg-white text-muted border-end-0"><i class="fas fa-search"></i></span>
                <input type="text" id="faq-search-input" class="form-control border-start-0 rounded-end-3" placeholder="Search questions (e.g. gpa, library, fees)...">
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <?php if (empty($categories)): ?>
            <div class="glass-card p-4 text-center">
                <i class="fas fa-question-circle text-muted fs-2 mb-3"></i>
                <h5>No FAQ records available</h5>
                <p class="text-secondary mb-0">Please check back later or consult the AI Assistant.</p>
            </div>
        <?php else: ?>
            <div id="faq-accordion-container">
                <?php $idx = 1; ?>
                <?php foreach ($categories as $catName => $items): ?>
                    <div class="faq-category-block mb-4">
                        <h4 class="mb-3 text-teal" style="color: #0F766E;"><i class="fas fa-tags me-2 fs-5"></i><?php echo sanitize_html($catName); ?></h4>
                        
                        <div class="accordion" id="accordionFAQ-<?php echo str_replace(' ', '', $catName); ?>">
                            <?php foreach ($items as $item): ?>
                                <div class="accordion-item accordion-custom-item faq-item">
                                    <h2 class="accordion-header" id="heading-<?php echo $item['id']; ?>">
                                        <button class="accordion-button accordion-custom-button collapsed faq-question-btn" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-<?php echo $item['id']; ?>" aria-expanded="false" aria-controls="collapse-<?php echo $item['id']; ?>">
                                            <?php echo sanitize_html($item['question']); ?>
                                        </button>
                                    </h2>
                                    <div id="collapse-<?php echo $item['id']; ?>" class="accordion-collapse collapse" aria-labelledby="heading-<?php echo $item['id']; ?>" data-bs-parent="#accordionFAQ-<?php echo str_replace(' ', '', $catName); ?>">
                                        <div class="accordion-body text-secondary" style="line-height:1.7;">
                                            <?php echo nl2br(sanitize_html($item['answer'])); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Quick chatbot trigger sidebar -->
    <div class="col-lg-4">
        <div class="glass-card p-4 mb-4">
            <h4 class="mb-3">Didn't find your answer?</h4>
            <p class="text-secondary small mb-3">Our AI assistant MuseSpark has access to the full campus database and can solve customized questions.</p>
            <a href="../assistant/" class="btn btn-primary-custom w-100"><i class="fas fa-robot me-2"></i>Ask MuseSpark AI</a>
        </div>
        <div class="widget-card">
            <h4 class="mb-2">Need Administrative Help?</h4>
            <p class="text-secondary small mb-0">For registration holds or credential changes, please write a support ticket from the landing page contact form or visit Block A.</p>
        </div>
    </div>
</div>

<!-- JS search script specifically for FAQ page -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("faq-search-input");
    
    if (searchInput) {
        searchInput.addEventListener("keyup", function () {
            const query = this.value.toLowerCase().trim();
            const faqItems = document.querySelectorAll(".faq-item");
            const categoryBlocks = document.querySelectorAll(".faq-category-block");
            
            faqItems.forEach(item => {
                const questionBtn = item.querySelector(".faq-question-btn");
                const bodyText = item.querySelector(".accordion-body");
                
                const questionText = questionBtn ? questionBtn.textContent.toLowerCase() : "";
                const bodyContent = bodyText ? bodyText.textContent.toLowerCase() : "";
                
                if (questionText.includes(query) || bodyContent.includes(query)) {
                    item.style.display = "";
                } else {
                    item.style.display = "none";
                }
            });

            // Hide category headers if all children are hidden
            categoryBlocks.forEach(block => {
                const visibleChildren = block.querySelectorAll(".faq-item[style='']");
                const totalChildren = block.querySelectorAll(".faq-item");
                
                let hiddenCount = 0;
                totalChildren.forEach(item => {
                    if (item.style.display === "none") {
                        hiddenCount++;
                    }
                });

                if (hiddenCount === totalChildren.length) {
                    block.style.display = "none";
                } else {
                    block.style.display = "";
                }
            });
        });
    }
});
</script>

<?php
require_once 'includes/footer.php';
?>
