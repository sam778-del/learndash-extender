/*
 * Template Name: Hameamenet - HTML5 Dashboard
 * Author: shalevlevi - (https://www.fiverr.com/shalevlevi)
 * Version: 1.0
 * Copyright 2025 shalevlevi

===========================================
    
    All jQuery section Include: 

    01. prealoder start
    02. smooth scroll start
    03. sticky header start
    04. show or hide start
    05. animate scroll start
    06. hamburger menu start
    07. quize popup menu start
    08. time counter menu start

===========================================


*/


(function ($) {
    "use strict";

    $(window).on('load', function(){

        //01. prealoder start
        $("#preloader").delay(1800).fadeOut("slow");

    });

    $(document).ready(function () {

        //02. smooth scroll start
        function smoothScroolInit() {
            $('.back-to-top').smoothScroll({
                speed: 1000
            });
        }
        smoothScroolInit();

        //03. sticky header start
        function sticky_header(){
            var wind = $(window);
            var sticky = $('header');
            wind.on('scroll', function () {
                var scroll = wind.scrollTop();
                if (scroll <5) {
                    sticky.removeClass('sticky');
                } else {
                    sticky.addClass('sticky');
                }
            });
        }
        sticky_header();

        //04. show or hide start
        $(window).on('scroll', function (event) {
            if ($(this).scrollTop() > 600) {
                $('.back-to-top').fadeIn(200);
            } else {
                $('.back-to-top').fadeOut(200);
            }
        });

        //05. animate scroll start
        $('.back-to-top').on('click', function (event) {
            event.preventDefault();

            $('html, body').animate({
                scrollTop: 0,
            }, 1500);
        });

        //06. hamburger menu start
        $('.hamburger_menu, .overlay').on('click', function () {
            $('.hamburger_menu .line_top').toggleClass('current');
            $('.hamburger_menu .line_center').toggleClass('current');
            $('.hamburger_menu .line_bottom').toggleClass('current');
            $('.sidebar_position').toggleClass('open');
            $('.overlay').toggleClass('overlay_add');
        });

        //07. quize popup menu start
        // $('.quize_popup_wrap .quize_popup_item button').on('click', function () {
        //     $('.quize_popup_wrap').toggleClass('add');
        // });

        //08. time counter menu start
        $('.time_counter_wrapper').on('click', function () {
            $('.time_counter_wrap').toggleClass('add');
        });


    });

})(jQuery);