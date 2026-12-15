var menuItems = ['Specials','Beverages','Desserts'];

$(document).ready(function() {
    for(var i = 0; i < menuItems.length; i++) {
        var listItem = $('<li>').text(menuItems[i]).prop('id', menuItems[i]);
        var redirect = $('<a href="#">').append(listItem).addClass('a-menu')
        $('menu-ul')
    }
})

(function( $ ) {
    $.Shop = function( element ) {
        this.$element = $( element ); // top-level element
        this.init();
    };

    $.Shop.prototype = {
        init: function() {
            // initializes properties and methods
        }
    };

    $(function() {
        var shop = new $.Shop( "#site" ); // object's instance
    });

})( jQuery );


$(function() {
    var shop = new $.Shop( "#site" );
    console.log( shop.$element );
});
