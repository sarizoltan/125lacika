    </main>
<!-- Tartalom vége -->

</div>
<!-- admin-main vége -->

<?php if (!empty($extraJs)): ?>
    <?php foreach ($extraJs as $js): ?>
        <script src="<?= e($js) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>

<script src="<?= ASSETS_URL ?>/js/admin.js"></script>


</body>
</html>