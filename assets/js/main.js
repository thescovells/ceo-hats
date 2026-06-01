// assets/js/main.js

document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('tinder-container');
    const progressEl = document.getElementById('deck-progress');
    let cardsData = window.INITIAL_CARDS_DATA || [];
    let currentCardIndex = 0;
    
    // Prefix for cross-app isolation
    const LS_PREFIX = 'ceo_hats_';

    // Retrieve saved state if any (for URL matching)
    const urlParams = new URLSearchParams(window.location.search);
    const deckId = urlParams.get('deck') || 'default';
    const savedIndex = localStorage.getItem(`${LS_PREFIX}${deckId}_index`);
    if (savedIndex !== null && parseInt(savedIndex) < cardsData.length) {
        currentCardIndex = parseInt(savedIndex);
    }

    // Session state variables
    window.currentClaims = {};
    window.myTeam = null;
    window.tempTeam = null;
    window.myClaim = null;
    window.sessionStatus = 'active';

    if (cardsData.length === 0) {
        container.innerHTML = '<div class="text-white text-center mt-20">No cards available.</div>';
        return;
    }

    // Initialize UI
    renderCards();
    updateProgress();

    // Initialize live session features if session code is active
    if (window.SESSION_CODE) {
        initSession();
    }

    function renderCards() {
        container.innerHTML = '';
        
        let displayCards = cardsData;
        let displayIndex = currentCardIndex;
        
        if (window.SESSION_CODE && window.myClaim) {
            const claimedCard = cardsData.find(c => c.name === window.myClaim);
            if (claimedCard) {
                displayCards = [claimedCard];
                displayIndex = 0;
            }
        }
        
        // Render from end to current to stack them properly
        for (let i = displayCards.length - 1; i >= displayIndex; i--) {
            const data = displayCards[i];
            const isTopCard = i === displayIndex;
            
            const cardEl = document.createElement('div');
            cardEl.className = 'tinder-card';
            cardEl.dataset.index = i;
            cardEl.dataset.cardName = data.name;
            
            // Calculate stacking class
            let stackDiff = i - currentCardIndex;
            if (window.SESSION_CODE && window.myClaim) {
                stackDiff = 0;
            }
            if (stackDiff === 0) cardEl.classList.add('stacked-0');
            else if (stackDiff === 1) cardEl.classList.add('stacked-1');
            else if (stackDiff === 2) cardEl.classList.add('stacked-2');
            else cardEl.classList.add('stacked-hidden');

            // Handle image with fallback
            const imgPath = `/ceo-hats/assets/images/${data.image_filename}`;
            const fallbackImg = `https://ui-avatars.com/api/?name=${encodeURIComponent(data.name)}&background=random&color=fff&size=256&font-size=0.33`;

            // Style Bullets HTML
            let bulletsHtml = '';
            if (data.style_bullets_array && data.style_bullets_array.length > 0) {
                bulletsHtml = '<ul class="mt-4 space-y-2">';
                data.style_bullets_array.forEach(bullet => {
                    bulletsHtml += `
                        <li class="flex items-start text-sm text-slate-350 text-left">
                            <svg class="w-4 h-4 mt-0.5 mr-2 text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span>${bullet}</span>
                        </li>`;
                });
                bulletsHtml += '</ul>';
            }

            // Claim Button HTML block
            const claimBtnHtml = window.SESSION_CODE ? `
                <button class="claim-btn text-white font-bold py-2 px-4 rounded-xl text-xs uppercase mt-3 cursor-pointer shrink-0" data-card-name="${data.name.replace(/"/g, '&quot;')}">
                    Claim CEO
                </button>
            ` : '';

            // Lock Overlay HTML block
            const lockOverlayHtml = window.SESSION_CODE ? `
                <div class="lock-overlay">
                    <!-- Top Section: Status badge -->
                    <div class="flex flex-col items-center">
                        <div class="lock-icon text-3xl mb-1">🔒</div>
                        <h3 class="lock-title text-[10px] font-bold text-amber-400 uppercase tracking-widest">Locked</h3>
                    </div>
                    
                    <!-- Middle Spacer (allows CEO name to show through clearly) -->
                    <div class="h-16 pointer-events-none"></div>
                    
                    <!-- Bottom Section: Claimant team pill -->
                    <div class="w-full flex justify-center pb-2">
                        <span class="lock-team text-[11px] font-bold text-slate-200 bg-slate-950/80 border border-white/10 px-3 py-1.5 rounded-full inline-block truncate max-w-full"></span>
                    </div>
                </div>
            ` : '';

            cardEl.innerHTML = `
                <div class="flip-container">
                    <!-- Front of Card -->
                    <div class="card-front card-face">
                        <div class="my-claim-badge hidden absolute top-4 left-4 z-20 bg-emerald-500/95 text-white text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-wider shadow-lg flex items-center gap-1 border border-white/20">
                            <span>👑</span>
                            <span>Your CEO Hat</span>
                        </div>
                        ${lockOverlayHtml}
                        <div class="h-1/2 w-full relative">
                            <img src="${imgPath}" onerror="this.src='${fallbackImg}'" alt="${data.name}" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/90 to-transparent"></div>
                            <div class="absolute bottom-4 left-4 right-4 text-left">
                                <h2 class="text-2xl font-bold text-white font-playfair">${data.name}</h2>
                                <p class="text-blue-300 font-medium text-sm tracking-wide uppercase">${data.company}</p>
                            </div>
                        </div>
                        <div class="h-1/2 p-5 flex flex-col items-center justify-center text-center">
                            <span class="inline-block badge-gradient text-white text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider mb-2">
                                ${data.archetype}
                            </span>
                            ${claimBtnHtml}
                            <p class="text-[11px] text-slate-400 italic mt-2">Tap to reveal provocations</p>
                        </div>
                    </div>

                    <!-- Back of Card -->
                    <div class="card-back card-face">
                        <div class="my-claim-badge hidden absolute top-4 right-4 z-20 bg-emerald-500/95 text-white text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-wider shadow-lg flex items-center gap-1 border border-white/20">
                            <span>👑</span>
                            <span>Your CEO Hat</span>
                        </div>
                        ${lockOverlayHtml}
                        <div class="mb-4 pb-4 border-b border-white/10 text-left">
                            <h3 class="font-playfair text-xl font-bold text-white mb-1">${data.name}</h3>
                            <p class="text-xs text-slate-400 leading-relaxed">${data.background}</p>
                            ${bulletsHtml}
                        </div>
                        
                        <div class="space-y-3 flex-1 overflow-y-auto pr-1">
                            <!-- Shared Provocations -->
                            ${(() => {
                                let html = '';
                                if (window.DECK_SHARED_PROVOCATIONS && window.DECK_SHARED_PROVOCATIONS.length > 0) {
                                    window.DECK_SHARED_PROVOCATIONS.forEach(prov => {
                                        const trimmed = prov ? prov.trim() : '';
                                        if (trimmed) {
                                            html += `
                                                <div class="bg-blue-900/40 border border-blue-500/30 rounded-lg p-3 flex items-center justify-center text-center min-h-[60px]">
                                                    <p class="text-xs sm:text-sm font-medium text-slate-100">${trimmed}</p>
                                                </div>`;
                                        }
                                    });
                                }
                                return html;
                            })()}

                            <!-- Specific Provocations -->
                            ${(() => {
                                let html = '';
                                const specProvs = [data.specific_prov_1, data.specific_prov_2, data.specific_prov_3];
                                specProvs.forEach(prov => {
                                    const trimmed = prov ? prov.trim() : '';
                                    if (trimmed) {
                                        html += `
                                            <div class="bg-purple-900/40 border border-purple-500/30 rounded-lg p-3 flex items-center justify-center text-center min-h-[60px]">
                                                <p class="text-xs sm:text-sm font-medium text-slate-100">${trimmed}</p>
                                            </div>`;
                                    }
                                });
                                return html;
                            })()}
                        </div>
                        ${claimBtnHtml}
                    </div>
                </div>
            `;

            container.appendChild(cardEl);

            // Attach event listeners to the top card only
            if (isTopCard) {
                initCardGestures(cardEl);
            }
        }

        // Apply claims styling immediately to newly rendered card elements
        if (window.SESSION_CODE) {
            updateClaimsUI();
        }
    }

    function initCardGestures(cardEl) {
        const hammer = new Hammer(cardEl);

        // Tap to flip using Hammer.js
        hammer.on('tap', (e) => {
            if (cardEl.classList.contains('is-dragging')) return;
            // Prevent flipping if tapping claim button or locked overlay
            if (e.target.closest('.claim-btn') || e.target.closest('.lock-overlay')) {
                return;
            }
            cardEl.classList.toggle('is-flipped');
        });

        hammer.on('panstart', () => {
            const cardName = cardEl.dataset.cardName;
            // Lock panning/swiping if the card is claimed by us
            if (window.SESSION_CODE && window.myClaim === cardName) {
                return;
            }
            cardEl.classList.add('is-dragging');
            cardEl.style.transition = 'none'; // Disable transition while dragging
        });

        hammer.on('panmove', (e) => {
            if (!cardEl.classList.contains('is-dragging')) return;
            if (e.deltaX === 0) return;
            const xMulti = e.deltaX * 0.05;
            const yMulti = e.deltaY / 80;
            const rotate = xMulti * yMulti;
            
            cardEl.style.transform = `translate(${e.deltaX}px, ${e.deltaY}px) rotate(${rotate}deg)`;
        });

        hammer.on('panend pancancel', (e) => {
            if (!cardEl.classList.contains('is-dragging')) return;
            cardEl.classList.remove('is-dragging');
            cardEl.style.transition = 'transform 0.3s ease, box-shadow 0.3s ease';

            if (e.type === 'pancancel') {
                cardEl.style.transform = '';
                return;
            }

            const moveOutWidth = document.body.clientWidth;
            const keep = Math.abs(e.deltaX) < 80 && Math.abs(e.velocityX) < 0.5;

            if (keep) {
                // Snap back
                cardEl.style.transform = '';
            } else {
                // Swipe away
                const endX = Math.max(Math.abs(e.velocityX) * moveOutWidth, moveOutWidth);
                const toX = e.deltaX > 0 ? endX : -endX;
                const endY = Math.abs(e.velocityY) * moveOutWidth;
                const toY = e.deltaY > 0 ? endY : -endY;
                const xMulti = e.deltaX * 0.05;
                const yMulti = e.deltaY / 80;
                const rotate = xMulti * yMulti;

                cardEl.style.transform = `translate(${toX}px, ${toY + e.deltaY}px) rotate(${rotate}deg)`;
                
                // Advance card index
                setTimeout(() => {
                    cardEl.remove();
                    nextCard();
                }, 300);
            }
        });
    }

    function nextCard() {
        currentCardIndex++;
        
        // Loop back if at the end
        if (currentCardIndex >= cardsData.length) {
            currentCardIndex = 0; // Infinite loop of cards
        }
        
        // Save state
        localStorage.setItem(`${LS_PREFIX}${deckId}_index`, currentCardIndex);
        
        // Re-render
        renderCards();
        updateProgress();
    }

    function updateProgress() {
        const progressContainer = document.getElementById('progress-container');
        
        if (window.SESSION_CODE && window.myClaim) {
            if (progressContainer) {
                progressContainer.innerHTML = `<span class="text-xs font-bold text-emerald-400 uppercase tracking-wider flex items-center gap-1">👑 Claimed</span>`;
            }
        } else {
            if (progressContainer) {
                progressContainer.innerHTML = `<span id="deck-progress">${currentCardIndex + 1}</span> / ${cardsData.length}`;
            } else if (progressEl) {
                progressEl.textContent = currentCardIndex + 1;
            }
        }
    }

    function getTopCard() {
        if (window.SESSION_CODE && window.myClaim) {
            return container.querySelector('.tinder-card');
        }
        return container.querySelector(`.tinder-card[data-index="${currentCardIndex}"]`);
    }

    function swipeCard(direction) {
        const topCard = getTopCard();
        if (!topCard) return;

        const cardName = topCard.dataset.cardName;
        // Lock swiping via control keys/buttons if the card is claimed by us
        if (window.SESSION_CODE && window.myClaim === cardName) {
            return;
        }

        topCard.style.transition = 'transform 0.4s cubic-bezier(0.25, 0.8, 0.25, 1)';
        const moveOutWidth = document.body.clientWidth || 500;
        const toX = direction === 'right' ? moveOutWidth : -moveOutWidth;
        const rotate = direction === 'right' ? 15 : -15;

        topCard.style.transform = `translate(${toX}px, 0) rotate(${rotate}deg)`;
        
        setTimeout(() => {
            topCard.remove();
            nextCard();
        }, 400);
    }

    // Listen for arrow keys to swipe
    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') {
            swipeCard('left');
        } else if (e.key === 'ArrowRight') {
            swipeCard('right');
        }
    });

    // Listen for backup control buttons
    const btnSwipeLeft = document.getElementById('btn-swipe-left');
    const btnSwipeRight = document.getElementById('btn-swipe-right');
    const btnFlip = document.getElementById('btn-flip');

    if (btnSwipeLeft) {
        btnSwipeLeft.addEventListener('click', (e) => {
            e.stopPropagation();
            swipeCard('left');
        });
    }
    if (btnSwipeRight) {
        btnSwipeRight.addEventListener('click', (e) => {
            e.stopPropagation();
            swipeCard('right');
        });
    }
    if (btnFlip) {
        btnFlip.addEventListener('click', (e) => {
            e.stopPropagation();
            const topCard = getTopCard();
            if (topCard) {
                // Prevent flipping if locked overlay is visible
                if (topCard.querySelector('.lock-overlay.active')) return;
                topCard.classList.toggle('is-flipped');
            }
        });
    }

    /* Live Claiming Session Module */
    function initSession() {
        const teamForm = document.getElementById('team-form');
        const teamInput = document.getElementById('team-name-input');
        const teamModal = document.getElementById('team-modal');
        const teamCancelBtn = document.getElementById('team-cancel-btn');

        // Handle team name submission
        teamForm.addEventListener('submit', async (e) => {
            const teamName = teamInput.value.trim();
            if (!teamName) return;

            try {
                const formData = new FormData();
                formData.append('team_name', teamName);
                formData.append('session', window.SESSION_CODE);

                const response = await fetch('api.php?action=set_team', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    window.myTeam = teamName;
                    teamModal.classList.add('hidden');
                    renderCards();
                    updateProgress();
                    fetchClaims();
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (err) {
                alert('Connection error. Failed to join session.');
            }
        });

        // Handle cancelling the claim
        if (teamCancelBtn) {
            teamCancelBtn.addEventListener('click', async () => {
                try {
                    const response = await fetch(`api.php?action=release_claim&session=${window.SESSION_CODE}`, {
                        method: 'POST'
                    });
                    const data = await response.json();
                    if (data.success) {
                        window.myClaim = null;
                        teamModal.classList.add('hidden');
                        renderCards();
                        updateProgress();
                        fetchClaims();
                    } else {
                        alert('Error: ' + data.error);
                    }
                } catch (err) {
                    alert('Connection error. Failed to cancel claim.');
                }
            });
        }

        // Set up event delegation for claim buttons inside swiper container
        container.addEventListener('click', (e) => {
            const claimBtn = e.target.closest('.claim-btn');
            if (claimBtn) {
                e.stopPropagation(); // Avoid flipping the card
                const cardName = claimBtn.dataset.cardName;
                claimCard(cardName);
            }
        });

        // Setup Polling
        fetchClaims();
        setInterval(fetchClaims, 2000);
    }

    async function fetchClaims() {
        if (!window.SESSION_CODE) return;
        try {
            const response = await fetch(`api.php?action=get_claims&session=${window.SESSION_CODE}`);
            const data = await response.json();
            
            if (data.success) {
                window.currentClaims = data.claims || {};
                window.myTeam = data.my_team;
                window.tempTeam = data.temp_team;
                
                const oldMyClaim = window.myClaim;
                window.myClaim = data.my_claim;
                window.sessionStatus = data.session_status;

                // Handle modal visibility: show modal ONLY if the team has claimed a card but not registered their actual name
                const teamModal = document.getElementById('team-modal');
                if (window.myClaim && !window.myTeam) {
                    teamModal.classList.remove('hidden');
                } else {
                    teamModal.classList.add('hidden');
                }

                // If myClaim status changed (e.g. from null to a card or vice versa), re-render
                if (oldMyClaim !== window.myClaim) {
                    renderCards();
                    updateProgress();
                } else {
                    updateClaimsUI();
                }
            } else {
                if (data.error === 'Invalid session code.') {
                    alert('This live session has been closed and deleted by the facilitator.');
                    window.location.href = 'index.php';
                }
            }
        } catch (err) {
            console.error('Error polling claims:', err);
        }
    }

    async function claimCard(cardName) {
        if (window.sessionStatus !== 'active') {
            alert('This session is closed. No claims allowed.');
            return;
        }

        if (window.myClaim) {
            alert(`Your team already claimed "${window.myClaim}". Limit 1 CEO per team.`);
            return;
        }

        try {
            const formData = new FormData();
            formData.append('card_name', cardName);
            formData.append('session', window.SESSION_CODE);

            const response = await fetch('api.php?action=claim', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                // Claim successful! Refetch claims immediately to update visual badge and trigger team modal
                fetchClaims();
            } else {
                alert('Claim failed: ' + data.error);
            }
        } catch (err) {
            alert('Claim request failed. Check your internet connection.');
        }
    }

    function updateClaimsUI() {
        // Toggle Swiper control buttons visibility depending on whether we claimed a card
        const btnSwipeLeft = document.getElementById('btn-swipe-left');
        const btnSwipeRight = document.getElementById('btn-swipe-right');
        if (window.SESSION_CODE && window.myClaim) {
            if (btnSwipeLeft) btnSwipeLeft.classList.add('hidden');
            if (btnSwipeRight) btnSwipeRight.classList.add('hidden');
        } else {
            if (btnSwipeLeft) btnSwipeLeft.classList.remove('hidden');
            if (btnSwipeRight) btnSwipeRight.classList.remove('hidden');
        }

        const cards = container.querySelectorAll('.tinder-card');
        cards.forEach(cardEl => {
            const cardName = cardEl.dataset.cardName;
            const overlays = cardEl.querySelectorAll('.lock-overlay');
            const claimBtns = cardEl.querySelectorAll('.claim-btn');
            const myClaimBadges = cardEl.querySelectorAll('.my-claim-badge');
            
            const claimedBy = window.currentClaims[cardName];
            
            if (claimedBy) {
                const isMyClaim = (window.myTeam && claimedBy.toLowerCase() === window.myTeam.toLowerCase()) ||
                                  (window.tempTeam && claimedBy.toLowerCase() === window.tempTeam.toLowerCase());
                
                if (isMyClaim) {
                    // Hide lock overlays for our own claim
                    overlays.forEach(overlay => {
                        overlay.classList.remove('active', 'my-claim');
                    });
                    // Show our claim badges
                    myClaimBadges.forEach(badge => {
                        badge.classList.remove('hidden');
                    });
                } else {
                    // Show lock overlay for other teams' claims
                    overlays.forEach(overlay => {
                        overlay.classList.add('active');
                        overlay.classList.remove('my-claim');
                        const ceoNameEl = overlay.querySelector('.lock-ceo-name');
                        const titleEl = overlay.querySelector('.lock-title');
                        const teamEl = overlay.querySelector('.lock-team');
                        const iconEl = overlay.querySelector('.lock-icon');
                        
                        if (ceoNameEl) ceoNameEl.textContent = cardName;
                        if (iconEl) iconEl.textContent = '🔒';
                        if (titleEl) titleEl.textContent = 'Locked';
                        
                        const displayClaimant = (claimedBy.startsWith('Temp_')) ? "another team (pending)" : claimedBy;
                        if (teamEl) teamEl.textContent = `Claimed by ${displayClaimant}`;
                    });
                    
                    // Hide our claim badges
                    myClaimBadges.forEach(badge => {
                        badge.classList.add('hidden');
                    });
                }
                
                claimBtns.forEach(btn => {
                    btn.disabled = true;
                    btn.textContent = isMyClaim ? 'Claimed by You' : `Claimed by ${claimedBy.startsWith('Temp_') ? 'another team' : claimedBy}`;
                });
            } else {
                overlays.forEach(overlay => {
                    overlay.classList.remove('active', 'my-claim');
                });
                myClaimBadges.forEach(badge => {
                    badge.classList.add('hidden');
                });
                
                claimBtns.forEach(btn => {
                    // Disable button if user already claimed another card
                    if (window.myClaim) {
                        btn.disabled = true;
                        btn.textContent = 'Claim Limit Reached';
                    } else {
                        btn.disabled = false;
                        btn.textContent = 'Claim CEO';
                    }
                });
            }
        });
    }
});
