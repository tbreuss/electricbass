<?php if (!empty($artist)): ?>
<div class="embed-placeholder" data-embed-type="spotify">
    <button type="button" class="button button--secondary button-small">Spotify-Player laden</button>
    <template>
        <iframe src="https://open.spotify.com/embed/artist/<?php echo $artist ?>" width="300" height="380" frameborder="0" allowtransparency="true" allow="encrypted-media"></iframe>
    </template>
</div>
<?php endif; ?>
