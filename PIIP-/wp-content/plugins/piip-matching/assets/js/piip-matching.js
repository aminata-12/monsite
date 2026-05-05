jQuery(function($){
    $(document).on('click', '.piip-apply-offer', function(e){
        e.preventDefault();
        var $btn = $(this);
        var offerId = $btn.data('offer-id');

        if (!offerId) {
            alert('Offre inconnue');
            return;
        }

        if ($btn.data('processing')) return;
        $btn.data('processing', true).prop('disabled', true).text('Traitement...');

        $.post(piipMatching.ajax_url, {
            action: 'piip_apply_offer',
            offer_id: offerId,
            nonce: piipMatching.nonce
        }, function(res) {
            if (res.success) {
                $btn.text('Candidature envoyée').prop('disabled', true);
            } else {
                alert('Erreur : ' + (res.data || 'Echec'));
                $btn.prop('disabled', false).text('Postuler 1-clic').data('processing', false);
            }
        }).fail(function() {
            alert('Erreur réseau');
            $btn.prop('disabled', false).text('Postuler 1-clic').data('processing', false);
        });
    });
});
