<div class="page-heading"><div><p class="eyebrow">FOOD OBSERVATIONS</p><h1>Food Freshness Checker</h1><p>Upload a food image for a model-generated visual estimate. Results are not a food-safety guarantee.</p></div></div>
<?php if (!empty($predictionResult)): ?>
<section class="prediction-result panel" aria-live="polite">
    <img src="image.php?scan=<?= (int) $predictionResult['id'] ?>" alt="Uploaded image of <?= h($predictionResult['food_name']) ?>" loading="lazy">
    <div><p class="eyebrow">MODEL ESTIMATE · <?= h(date('M j, Y · g:i A', strtotime($predictionResult['created_at']))) ?></p><h2><?= h($predictionResult['food_name']) ?></h2><span class="badge badge-<?= $predictionResult['freshness'] === 'Fresh' ? 'success' : ($predictionResult['freshness'] === 'Spoiled' ? 'danger' : 'warning') ?>"><?= h($predictionResult['freshness']) ?></span><p><strong>Model confidence score:</strong> <?= $predictionResult['confidence'] === null ? 'Not available' : h($predictionResult['confidence']) . '%' ?></p><p><?= h($predictionResult['recommendation']) ?></p><p class="small-note">This score is not the probability that food is safe. Use established food-safety practices.</p><a class="button button-outline" href="index.php?page=history">View saved history</a></div>
</section>
<?php elseif (isset($_GET['result'])): ?><div class="empty-state panel">This saved result is unavailable or does not belong to your account. <a href="index.php?page=history">Open your history</a>.</div><?php endif; ?>
<form class="checker-layout" method="post" action="index.php?page=checker" enctype="multipart/form-data" data-prediction-form>
    <?= csrf_field() ?>
    <input type="hidden" name="classify" value="1">
    <section class="panel checker-form">
        <div class="drop-zone" data-drop-zone>
            <div data-preview-placeholder><span class="upload-icon" aria-hidden="true">⇧</span><strong>Drag and drop an image here</strong><span>JPG, PNG or WEBP · max 5 MB</span></div>
            <img data-image-preview class="image-preview" alt="Selected food image preview" hidden>
            <label class="button button-outline browse-button">Browse image<input class="visually-hidden" type="file" name="food_image" data-image-input accept="image/jpeg,image/png,image/webp" required capture="environment"></label>
        </div>
        <div class="form-stack"><label>Food name<input name="food_name" maxlength="80" required placeholder="e.g. Tomato"></label><p class="muted">The uploaded image is sent to FoodGuard's trained model. A confidence score describes model output only.</p><button type="submit" class="button button-primary" name="classify" value="1" data-submit-prediction>Analyze food image</button></div>
    </section>
    <aside class="panel recommendation-panel"><span class="feature-icon" aria-hidden="true">ⓘ</span><h2>Use results carefully</h2><p>FoodGuard returns Fresh, Near Expiry, or Spoiled as a visual estimate. The model may be wrong and cannot detect all hazards.</p><p>Check storage history and package dates. Follow official food-safety guidance and discard food when you are unsure.</p><a href="index.php?page=safety">Read food safety guidance →</a></aside>
</form>
