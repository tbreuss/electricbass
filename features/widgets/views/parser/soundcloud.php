<?php if (!empty($tracks)): ?>
<div class="embed-placeholder" data-embed-type="soundcloud">
    <button type="button" class="button button--secondary button-small">Soundcloud-Player laden</button>
    <template>
        <iframe width="100%" height="166" scrolling="no" frameborder="no" allow="autoplay" src="https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/<?php echo $tracks ?>&color=0066cc"></iframe>
    </template>
</div>
<?php endif; ?>
