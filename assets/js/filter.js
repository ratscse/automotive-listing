jQuery(document).ready(function($) {
    const filterForm = $('#final-gear-live-filter');
    const resultsContainer = $('#final-gear-ajax-results');
    const loader = $('#filter-loader');

    function performSearch(page = 1) {
        // সিরিয়ালাইজ করা ডাটা
        const formData = filterForm.serialize();
        
        $.ajax({
            url: final_gear_ajax.ajax_url,
            type: 'POST',
            data: formData + '&action=final_gear_filter&nonce=' + final_gear_ajax.nonce + '&page=' + page,
            beforeSend: function() {
                resultsContainer.css('opacity', '0.5');
                loader.fadeIn();
            },
            success: function(res) {
                resultsContainer.css('opacity', '1');
                loader.fadeOut();
                if (res.success) {
                    resultsContainer.html(res.data);
                    // শুধুমাত্র পেজ ২, ৩ এ গেলে স্ক্রল করবে, প্রথমবার ফিল্টারে নয়
                    if(page > 1) {
                        $('html, body').animate({scrollTop: resultsContainer.offset().top - 100}, 500);
                    }
                }
            },
            error: function() {
                loader.fadeOut();
                resultsContainer.css('opacity', '1');
                console.error("AJAX error occurred.");
            }
        });
    }

    // ড্রপডাউন পরিবর্তন করলে সার্চ হবে (পেজ ১ থেকে শুরু হবে)
    filterForm.on('change', '.ajax-input', function() {
        performSearch(1);
    });

    // প্যাগিনেশন ক্লিকের নিখুঁত হ্যান্ডলিং
    $(document).on('click', '.final-gear-pagination a', function(e) {
        e.preventDefault();
        
        let page = 1;
        const href = $(this).attr('href');
        
        // ১. যদি URL এ paged=X থাকে (Standard structure)
        const pageMatch = href.match(/paged=(\d+)/);
        
        if (pageMatch) {
            page = pageMatch[1];
        } else {
            // ২. যদি URL এ paged না থাকে, তবে লিঙ্কের ভেতরকার টেক্সট থেকে নাম্বার নেওয়া
            const linkText = $(this).text();
            // শুধু নাম্বার হলে সেটিই পেজ নাম্বার
            if (!isNaN(linkText) && linkText !== "") {
                page = linkText;
            } else {
                // ৩. যদি নেক্সট/প্রিভিয়াস বাটন হয় (Optional handling)
                // আপনার current page tracker দরকার হবে যদি complex pagination চান
                return; 
            }
        }
        
        performSearch(page);
    });

    // রিসেট বাটন
    $('#reset-filter').on('click', function(e) {
        // ডিফল্ট রিসেট হতে সময় দিন তারপর সার্চ কল করুন
        setTimeout(() => {
            performSearch(1);
        }, 50);
    });
});