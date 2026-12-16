jQuery(document).ready(function() {
	jQuery(".menuicon").click(function (event) {
		event.preventDefault();
		jQuery( ".floatingnav" ).animate({
				'right': '0px'
			}, 900 );
		jQuery(this).addClass("opened");
	});
	jQuery(".closemenu").click(function (event) {
		event.preventDefault();
		jQuery( ".floatingnav" ).animate({
				'right': '-370px'
			}, 900 );
		jQuery(this).removeClass("opened");
	});  
}); 
jQuery(function() {
    jQuery('#main-menu').smartmenus();
});

jQuery(document).ready(function() {
    jQuery("#owl-demo").owlCarousel({
	  	pagination : false,
	  	autoPlay : true,
	  	items : 3,
	  	itemsDesktop : [1199, 3],
    	itemsDesktopSmall : [979, 2],
        itemsTablet : [768, 2],
      	navigation : true
    });
});

jQuery(document).ready(function() {
    jQuery("#sidebar-owl-demo").owlCarousel({
	  	pagination : true,
	  	autoPlay : true,
	  	items : 1,
	  	itemsDesktop : [1199, 1],
    	itemsDesktopSmall : [979, 1],
        itemsTablet : [768, 1],
      	navigation : false
    });
});

jQuery(document).ready(function() {
	jQuery('#faqs .faq-title').each(function() {
		var tis = jQuery(this), state = false, answer = tis.next('div').slideUp();
		tis.click(function() {
			state = !state;
			answer.slideToggle(state);
			tis.toggleClass('active',state);
		});
	});
});


window.onscroll = function() {myFunction()};
var header = document.getElementById("myPhone");
var sticky = header.offsetTop;
function myFunction() {
	if (window.pageYOffset > sticky) {
		header.classList.add("stickyPhone");
	} else {
		header.classList.remove("stickyPhone");
	}
}
