(() => {
    // Comment out all console.log statements in this file.
    const LS_KEY = 'peace-protocol-identities';
    
    // Utility function to check if REST API is available
    async function isRestApiAvailable() {
        try {
            const response = await fetch('/wp-json/', { method: 'HEAD' });
            return response.ok;
        } catch (e) {
            return false;
        }
    }
    
    function getIdentities() {
        try {
            const val = localStorage.getItem(LS_KEY);
            if (!val) return [];
            const arr = JSON.parse(val);
            if (Array.isArray(arr)) return arr;
        } catch (e) {}
        return [];
    }
    
    // Get IndieAuth identities (users authenticated via IndieAuth)
    function getIndieAuthIdentities() {
        try {
            const val = localStorage.getItem('peace-indieauth-identities');
            if (!val) return [];
            const arr = JSON.parse(val);
            if (Array.isArray(arr)) return arr;
        } catch (e) {}
        return [];
    }
    
    // Set IndieAuth identities
    function setIndieAuthIdentities(identities) {
        localStorage.setItem('peace-indieauth-identities', JSON.stringify(identities));
    }

    function setIdentities(identities) {
        localStorage.setItem(LS_KEY, JSON.stringify(identities));
    }

    // Always set up the global functions for the button/modal system
    window.peaceProtocolGetIdentities = getIdentities;
    window.peaceProtocolSetIdentities = setIdentities;
    window.peaceProtocolGetIndieAuthIdentities = getIndieAuthIdentities;
    window.peaceProtocolSetIndieAuthIdentities = setIndieAuthIdentities;

    // Debug logging
    // console.log('Peace Protocol: Global functions set up');
    // console.log('Peace Protocol: Identities found:', getIdentities().length);
    
    // Helper function to refresh IndieAuth tokens if needed
    async function refreshIndieAuthTokenIfNeeded(userId) {
        try {
            const ajaxurl = (typeof window.peaceprotocolData !== 'undefined' && window.peaceprotocolData.ajaxurl) ? window.peaceprotocolData.ajaxurl : (typeof window.ajaxurl !== 'undefined' ? window.ajaxurl : '/wp-admin/admin-ajax.php');
            const response = await fetch(ajaxurl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'peaceprotocol_refresh_indieauth_token',
                    user_id: userId,
                    _wpnonce: window.peaceprotocolData?.nonce || ''
                })
            });
            
            const result = await response.json();
            if (result.success) {
                // console.log('[Peace Protocol] IndieAuth token refreshed successfully');
                return result.data;
            } else {
                // console.log('[Peace Protocol] IndieAuth token refresh failed:', result.data);
                return false;
            }
        } catch (error) {
            // console.error('[Peace Protocol] IndieAuth token refresh error:', error);
            return false;
        }
    }
    
    // Make refresh function globally available
    window.peaceProtocolRefreshIndieAuthToken = refreshIndieAuthTokenIfNeeded;

    async function peaceProtocolStartRemoteLogin(domain) {
        const formData = new FormData();
        formData.append('action', 'peaceprotocol_peace_start');
        formData.append('remote_site', domain);
        formData.append('_wpnonce', window.peaceprotocolData && window.peaceprotocolData.authNonce ? window.peaceprotocolData.authNonce : '');
        const ajaxurl = (typeof window.peaceprotocolData !== 'undefined' && window.peaceprotocolData.ajaxurl) ? window.peaceprotocolData.ajaxurl : (typeof window.ajaxurl !== 'undefined' ? window.ajaxurl : '/wp-admin/admin-ajax.php');
        const response = await fetch(ajaxurl, {
            method: 'POST',
            credentials: 'same-origin',
            body: formData
        });
        const result = await response.json();
        if (!result.success || !result.data || !result.data.redirect) {
            alert((result && result.data) ? result.data : 'Could not start Peace Protocol login.');
            return;
        }
        window.location.href = result.data.redirect;
    }

    // Federated login logic
    if (typeof window.peaceProtocolFederatedLogin !== 'function') {
    window.peaceProtocolFederatedLogin = function(options = {}) {
        // console.log('[Peace Protocol] FederatedLogin called', options);
        // console.log('[Peace Protocol] Function source:', window.peaceProtocolFederatedLogin.toString().substring(0, 100) + '...');
        // options: { onComplete(site, token), onError(err) }
        
        // Always show the federated login modal to allow users to authenticate as a different site
        // This allows users to send peace as Site A even when they're on Site B and have a token for Site B
        // console.log('[Peace Protocol] Showing federated login modal to allow authentication as different site');
        
        // Wait for the modal function to be available
        function tryShowModal() {
            if (window.peaceProtocolShowFederatedModal) {
                // console.log('[Peace Protocol] ShowFederatedModal function exists, showing modal');
                    window.peaceProtocolShowFederatedModal(function(domain) {
                    peaceProtocolStartRemoteLogin(domain);
                });
            } else {
                // console.log('[Peace Protocol] ShowFederatedModal function not available yet, retrying...');
                setTimeout(tryShowModal, 100);
            }
        }
        
        tryShowModal();
    };
    }

    // Always-available function to show federated login modal (even if identity is present)
    window.peaceProtocolShowFederatedLoginModal = function() {
        // Always show the federated login modal to allow users to authenticate as a different site
        // This allows users to send peace as Site A even when they're on Site B and have a token for Site B
        // console.log('[Peace Protocol] ShowFederatedLoginModal called - showing federated login modal');
        
        if (window.peaceProtocolShowFederatedModal) {
            window.peaceProtocolShowFederatedModal(function(domain) {
                peaceProtocolStartRemoteLogin(domain);
            });
        }
    };

    // On page load, check for peace federated code in URL (only when returning from another site)
    (function() {
        const url = new URL(window.location.href);
        const code = url.searchParams.get('peace_federated_code');
        const site = url.searchParams.get('peace_federated_site');
        const state = url.searchParams.get('peace_federated_state');
        
        // Check for peace_authorization_code (after direct authorization request)
        const authCode = url.searchParams.get('peace_authorization_code');
        const authSite = url.searchParams.get('peace_federated_site');
        const authState = url.searchParams.get('peace_federated_state');
        
        // Check for IndieAuth callback parameters
        const indieAuthCode = url.searchParams.get('code');
        const indieAuthState = url.searchParams.get('state');
        const indieAuthIss = url.searchParams.get('iss');
        const indieAuthAction = url.searchParams.get('action');
        
        // Log what we found in the URL
        // console.log('[Peace Protocol] URL params - authCode:', authCode, 'site:', authSite, 'state:', authState);
        // console.log('[Peace Protocol] IndieAuth params - code:', indieAuthCode, 'state:', indieAuthState, 'iss:', indieAuthIss);
        
        // Handle authorization codes received in URL parameters
        if (authCode && authSite) {
            const cleanUrl = window.location.origin + window.location.pathname;
            window.history.replaceState({}, document.title, cleanUrl);
        }
        
        // Handle IndieAuth callback
                    if (indieAuthAction === 'peaceprotocol_indieauth_callback' && indieAuthCode && indieAuthState) {
            // console.log('[Peace Protocol] IndieAuth callback detected, processing...');
            
            // The IndieAuth callback is handled by the shortcodes.php JavaScript
            // This is just for logging and potential future enhancements
            // console.log('[Peace Protocol] IndieAuth callback parameters:', {
            //     code: indieAuthCode,
            //     state: indieAuthState,
            //     iss: indieAuthIss
            // });
        }
        
        // Note: Authorization code handling is now done server-side in template_redirect
        // The server will process the code, create the federated user, and redirect
        
        // Only run code exchange if we have all parameters AND we're returning from another site
        if (code && site && state) {
            const expectedState = localStorage.getItem('peace-federated-state');
            const returnUrl = localStorage.getItem('peace-federated-return');
            
            // Only proceed if we have a valid state and we're returning from the expected site
            if (state !== expectedState || !returnUrl) {
                cleanUpUrl();
                return;
            }

            async function tryFederatedExchange() {
                peaceProtocolStartRemoteLogin(site);
            }
            
            tryFederatedExchange();
        }
        
        const showModal = url.searchParams.get('peace_show_modal') === '1'
            || (window.peaceprotocolData && window.peaceprotocolData.showSendPeaceModal);

        if (showModal) {
            let attempts = 0;
            const openAfterLoginModal = function() {
                const modal = document.getElementById('peace-modal');
                if (window.peaceProtocolShowSendPeaceModal && modal) {
                    const opened = window.peaceProtocolShowSendPeaceModal(true);
                    if (opened !== false && modal.style.display === 'flex') {
                        const cleanUrl = window.location.origin + window.location.pathname;
                        window.history.replaceState({}, document.title, cleanUrl);
                        const ajaxurl = (window.peaceprotocolData && window.peaceprotocolData.ajaxurl) ? window.peaceprotocolData.ajaxurl : '/wp-admin/admin-ajax.php';
                        const nonce = (window.peaceprotocolData && (window.peaceprotocolData.sendPeaceNonce || window.peaceprotocolData.nonce)) ? (window.peaceprotocolData.sendPeaceNonce || window.peaceprotocolData.nonce) : '';
                        const body = new FormData();
                        body.append('action', 'peaceprotocol_modal_shown');
                        body.append('_wpnonce', nonce);
                        fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body: body }).catch(function() {});
                        return;
                    }
                }
                attempts += 1;
                if (attempts < 40) {
                    setTimeout(openAfterLoginModal, 150);
                }
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', openAfterLoginModal);
            } else {
                openAfterLoginModal();
            }
        }
        
        function cleanUpUrl() {
            const cleanUrl = window.location.origin + window.location.pathname;
            window.history.replaceState({}, document.title, cleanUrl);
        }
    })();
})(); 