/**
 * Car Comparison JavaScript
 * Save as: assets/js/compare.js
 */

(function($) {
    'use strict';

    // Format a number with the configured currency symbol + position.
    function money(value) {
        var c = (typeof finalGearCompare !== 'undefined' && finalGearCompare.currency) || { symbol: '৳', pos: 'before' };
        var n = parseFloat(value).toLocaleString();
        return c.pos === 'after' ? n + c.symbol : c.symbol + n;
    }

    // Resolve a customizer-defined label, with a hard-coded fallback.
    function txt(key, fallback) {
        try {
            if (typeof finalGearCompare !== 'undefined' && finalGearCompare.text && finalGearCompare.text[key]) {
                return finalGearCompare.text[key];
            }
        } catch (e) {}
        return fallback;
    }

    const CompareManager = {
        maxCompare: 3,
        storageKey: 'final_gear_compare_cars',
        
        init: function() {
            this.compareList = this.getCompareList();
            this.updateUI();
            this.bindEvents();
            
            // Load compare data if on compare page
            if ($('.final-gear-compare-wrapper').length) {
                this.loadCompareData();
            }
        },
        
        getCompareList: function() {
            const stored = localStorage.getItem(this.storageKey);
            return stored ? JSON.parse(stored) : [];
        },
        
        saveCompareList: function() {
            localStorage.setItem(this.storageKey, JSON.stringify(this.compareList));
        },
        
        addToCompare: function(postId) {
            postId = parseInt(postId);
            
            if (this.compareList.includes(postId)) {
                return false;
            }
            
            if (this.compareList.length >= this.maxCompare) {
                alert('You can compare maximum ' + this.maxCompare + ' cars. Please remove one to add another.');
                return false;
            }
            
            this.compareList.push(postId);
            this.saveCompareList();
            this.updateUI();
            return true;
        },
        
        removeFromCompare: function(postId) {
            postId = parseInt(postId);
            const index = this.compareList.indexOf(postId);
            
            if (index > -1) {
                this.compareList.splice(index, 1);
                this.saveCompareList();
                this.updateUI();
                
                // Update compare page UI if on it
                if ($('.final-gear-compare-wrapper').length) {
                    this.removeCarFromUI(postId);
                }
            }
        },
        
        isInCompare: function(postId) {
            return this.compareList.includes(parseInt(postId));
        },
        
        updateUI: function() {
            // Update all compare buttons
            $('.compare-btn').each((index, btn) => {
                const $btn = $(btn);
                const postId = parseInt($btn.data('post-id'));
                
                if (this.isInCompare(postId)) {
                    $btn.addClass('in-compare');
                    $btn.find('.compare-text').hide();
                    $btn.find('.compared-text').show();
                } else {
                    $btn.removeClass('in-compare');
                    $btn.find('.compare-text').show();
                    $btn.find('.compared-text').hide();
                }
            });
            
            // Update floating button
            const count = this.compareList.length;
            const $floating = $('#floating-compare');
            
            if (count > 0) {
                $floating.show();
                $floating.find('.compare-count').text(count);
            } else {
                $floating.hide();
            }
        },
        
        bindEvents: function() {
            const self = this;
            
            // Compare button click
            $(document).on('click', '.compare-btn', function(e) {
                e.preventDefault();
                const $btn = $(this);
                const postId = parseInt($btn.data('post-id'));
                
                if (self.isInCompare(postId)) {
                    self.removeFromCompare(postId);
                } else {
                    if (self.addToCompare(postId)) {
                        $btn.addClass('added-animation');
                        setTimeout(() => $btn.removeClass('added-animation'), 600);
                    }
                }
            });
            
            // Floating button click
            $(document).on('click', '#floating-compare', function(e) {
                e.preventDefault();
                window.location.href = finalGearCompare.comparePageUrl;
            });
            
            // Add car button on compare page
            $(document).on('click', '.add-car-btn', function(e) {
                e.preventDefault();
                window.location.href = finalGearCompare.archiveUrl;
            });
            
            // Remove car from compare page
            $(document).on('click', '.remove-car-btn', function(e) {
                e.preventDefault();
                const postId = parseInt($(this).data('post-id'));
                self.removeFromCompare(postId);
            });
        },
        
        loadCompareData: function() {
            const self = this;
            
            if (this.compareList.length === 0) {
                return;
            }
            
            $.ajax({
                url: finalGearCompare.ajaxurl,
                type: 'POST',
                data: {
                    action: 'final_gear_get_compare_data',
                    nonce: finalGearCompare.nonce,
                    post_ids: this.compareList
                },
                success: function(response) {
                    if (response.success) {
                        self.renderCompareData(response.data);
                    }
                },
                error: function() {
                    console.error('Failed to load compare data');
                }
            });
        },
        
        renderCompareData: function(data) {
            let slot = 1;
            
            for (const postId in data) {
                if (slot > 3) break;
                
                const car = data[postId];
                const $header = $('#car-slot-' + slot);
                
                // Build header HTML
                const headerHTML = `
                    <div class="car-info">
                        <div class="car-image">
                            ${car.image ? '<img src="' + car.image + '" alt="' + car.title + '">' : '<div class="no-image">No Image</div>'}
                        </div>
                        <div class="car-details">
                            <h3 class="car-title">${car.brand ? car.brand + ' ' : ''}${car.title}</h3>
                            ${car.fields.price ? '<div class="car-price">' + money(car.fields.price) + '</div>' : ''}
                            <a href="${car.permalink}" class="view-details">${txt('viewDetails', 'View Details')}</a>
                        </div>
                        <button class="remove-car-btn" data-post-id="${car.id}" title="Remove from comparison">
                            <span class="remove-icon">×</span>
                        </button>
                    </div>
                `;
                
                $header.html(headerHTML);
                $header.attr('data-post-id', car.id);
                
                // Fill in field values
                for (const field in car.fields) {
                    const value = car.fields[field];
                    const $cell = $('tr[data-field="' + field + '"] td[data-slot="' + slot + '"]');
                    
                    if (value) {
                        if (field === 'price' && !isNaN(value)) {
                            $cell.text(money(value));
                        } else if (field === 'mileage' && !isNaN(value)) {
                            $cell.text(parseFloat(value).toLocaleString() + ' km');
                        } else {
                            $cell.text(value);
                        }
                    } else {
                        $cell.text('-');
                    }
                }
                
                slot++;
            }
        },
        
        removeCarFromUI: function(postId) {
            postId = parseInt(postId);
            
            // Find which slot has this car
            let slotToRemove = null;
            for (let i = 1; i <= 3; i++) {
                const $slot = $('#car-slot-' + i);
                if (parseInt($slot.attr('data-post-id')) === postId) {
                    slotToRemove = i;
                    break;
                }
            }
            
            if (!slotToRemove) return;
            
            // Clear the header
            const $header = $('#car-slot-' + slotToRemove);

            // Add removing animation class
            $header.addClass('removing');

            // Wait for animation to complete before removing
            setTimeout(() => {
                // Clear the header
                const emptyHTML = `
                    <button class="add-car-btn" data-slot="${slotToRemove}">
                        <span class="plus-icon">+</span>
                        ${txt('addCar', 'Add Car to Compare')}
                    </button>
                `;
                $header.html(emptyHTML);
                $header.removeClass('removing');
                $header.removeAttr('data-post-id');
                
                // Animate field values clearing
                const $cells = $('td[data-slot="' + slotToRemove + '"]');
                $cells.css({
                    'opacity': '0',
                    'transform': 'translateX(-20px)',
                    'transition': 'all 0.3s ease'
                });
                
                setTimeout(() => {
                    $cells.text('-');
                    $cells.css({
                        'opacity': '1',
                        'transform': 'translateX(0)'
                    });
                    
                    // Reorganize remaining cars to fill gaps
                    this.reorganizeSlots();
                }, 300);
            }, 400);
        },
        
        reorganizeSlots: function() {
            // Get all filled slots
            const filledSlots = [];
            for (let i = 1; i <= 3; i++) {
                const $slot = $('#car-slot-' + i);
                const postId = $slot.attr('data-post-id');
                if (postId) {
                    filledSlots.push({
                        slot: i,
                        postId: parseInt(postId),
                        html: $slot.html()
                    });
                }
            }
            
            // Clear all slots
            for (let i = 1; i <= 3; i++) {
                const $slot = $('#car-slot-' + i);
                const emptyHTML = `
                    <button class="add-car-btn" data-slot="${i}">
                        <span class="plus-icon">+</span>
                        ${txt('addCar', 'Add Car to Compare')}
                    </button>
                `;
                $slot.html(emptyHTML);
                $slot.removeAttr('data-post-id');
                $('td[data-slot="' + i + '"]').text('-');
            }
            
            // If no cars left, we're done
            if (filledSlots.length === 0) return;
            
            // Reload data to reorganize properly
            this.loadCompareData();
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        CompareManager.init();
    });

})(jQuery);