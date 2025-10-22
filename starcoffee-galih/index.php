<?php
// Koneksi ke database
include "koneksi.php";
session_start();

// Tampilkan error sementara saat debugging (hapus/komentari di production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ===== TAMBAHKAN INI: Periksa apakah user sudah login =====
$is_logged_in = isset($_SESSION['customer_id']) || isset($_SESSION['admin_id']);
$username = '';

if (isset($_SESSION['username'])) {
    $username = $_SESSION['username'];
} elseif (isset($_SESSION['admin_username'])) {
    $username = $_SESSION['admin_username'];
}

// Inisialisasi cart jika belum ada
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Tambah produk ke cart (POST dari form produk)
if (isset($_POST['add_to_cart'])) {
    $id = (int) $_POST['id_produk'];
    $nama = trim($_POST['nama_produk']);
    $harga = (float) $_POST['harga_produk'];
    $image = trim($_POST['image'] ?? 'assets/img/default.png');
    $qty = isset($_POST['qty']) ? max(1, (int)$_POST['qty']) : 1;

    // jika item sudah ada di cart, tambah qty
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$id] = [
            'id_produk' => $id,
            'nama' => $nama,
            'harga' => $harga,
            'image' => $image,
            'qty' => $qty
        ];
    }

    // redirect untuk menghindari form resubmission
    header('Location: ' . $_SERVER['PHP_SELF'] . '#products');
    exit;
}

// Hapus item dari cart (GET)
if (isset($_GET['action']) && $_GET['action'] === 'remove' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    if (isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
    }
    header('Location: ' . $_SERVER['PHP_SELF'] . '#products');
    exit;
}

// Ambil data produk
$sql = "SELECT * FROM produk ORDER BY id_produk ASC";
$result = mysqli_query($koneksi, $sql);

if (!$result) {
    die("Query error: " . mysqli_error($koneksi));
}

$counter = 1;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!--=============== FAVICON ===============-->
    <link rel="shortcut icon" href="assets/img/favicon.png" type="image/x-icon">
    
    <!--=============== REMIXICONS ===============-->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicons/4.6.0/remixicons.min.css">
    
    <!--=============== SWIPER CSS ===============-->
    <link rel="stylesheet" href="assets/css/swiper-bundle.min.css">
    
    <!--=============== CSS ===============-->
    <link rel="stylesheet" href="assets/css/styles.css">
    
    <title>SASTRA COFFEE - Premium Coffee Experience</title>
    
    <style>
      /*=============== GOOGLE FONTS ===============*/
@import url("https://fonts.googleapis.com/css2?family=Montserrat:wght@100..900&family=Saira:wght@100..900&display=swap");

/*=============== VARIABLES CSS ===============*/
:root {
  --header-height: 3.5rem;
  /*========== Colors ==========*/
  /*Color mode HSL(hue, saturation, lightness)*/
  --first-color: hsl(166, 80%, 40%);
  --first-color-alt: hsl(166, 78%, 38%);
  --title-color: hsla(161, 94%, 13%, 1.00);
  --text-color: hsl(166, 12%, 40%);
  --white-color: hsl(166, 100%, 99%);
  --dark-color: hsl(166, 95%, 12%);
  --body-color: hsl(166, 56%, 18%);
  --body-white-color: hsl(0, 0%, 100%);
  --body-first-color: hsl(166, 80%, 40%);

  /*========== Font and typography ==========*/
  /*.5rem = 8px | 1rem = 16px ...*/
  --body-font: "Montserrat", serif;
  --second-font: "Saira", serif;
  --biggest-font-size: 4.5rem;
  --big-font-size: 2.5rem;
  --h1-font-size: 1.5rem;
  --h2-font-size: 1.25rem;
  --h3-font-size: 1rem;
  --normal-font-size: .938rem;
  --small-font-size: .813rem;

  /*========== Font weight ==========*/
  --font-regular: 400;
  --font-medium: 500;
  --font-semi-bold: 600;

  /*========== z index ==========*/
  --z-tooltip: 10;
  --z-fixed: 100;
}

/*========== Responsive typography ==========*/
@media screen and (min-width: 1150px) {
  :root {
    --biggest-font-size: 9rem;
    --big-font-size: 4rem;
    --h1-font-size: 2rem;
    --h2-font-size: 1.5rem;
    --h3-font-size: 1.25rem;
    --normal-font-size: 1rem;
    --small-font-size: .875rem;
  }
}

/*=============== BASE ===============*/
* {
  box-sizing: border-box;
  padding: 0;
  margin: 0;
}

html {
  scroll-behavior: smooth;
}

input,
button,
body {
  font-family: var(--body-font);
  font-size: var(--normal-font-size);
}

body {
  background-color: var(--body-color);
  color: var(--text-color);
}

input,
button {
  outline: none;
  border: none;
}

h1, h2, h3, h4 {
  font-family: var(--second-font);
  font-weight: var(--font-medium);
  line-height: 110%;
}

ul {
  list-style: none;
}

a {
  text-decoration: none;
}

img {
  display: block;
  max-width: 100%;
  height: auto;
}

/*=============== REUSABLE CSS CLASSES ===============*/
.container {
  max-width: 1120px;
  margin-inline: 1.5rem;
}

.grid {
  display: grid;
  gap: 1.5rem;
}

.section {
  padding-block: 5rem 4rem;
}

.section__title {
  text-align: center;
  font-size: var(--big-font-size);
  font-weight: var(--font-semi-bold);
  margin-bottom: 2.5rem;
}

.main {
  overflow: hidden;
}

/*=============== HEADER & NAV ===============*/

.nav{
  position: relative;
  height: var(--header-height);
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.nav__logo{
  color: var(--white-color);
  font-family: var(--second-font);
  font-weight: var(--font-semi-bold);
  transition: color .4s;
}

.nav__logo:hover{
  color: var(--first-color);
}

.nav__toggle,
.nav__close{
  display: flex;
  color: var(--white-color);
  font-size: 1.5rem;
  cursor: pointer;
}

/* Navigation for mobile devices */
@media screen and (max-width: 1150px){
  .nav__menu{
    position: fixed;
    top: -120%;
    left: 0;
    background-color: var(--body-color);
    width: 100%;
    padding-block: 4rem;
    box-shadow: 0 8px 16px hsla(0, 95%, 16%, 0.30);
    transition: top .4s;
  }
}

.nav__list{
  text-align: center;
  display: flex;
  flex-direction: column;
  row-gap: 2rem;
}

.nav__link{
  color: var(--white-color);
  font: var(--font-medium) var(--h1-font-size) var(--second-font);
  line-height: 110%;
  transition: color .4s;
}

.nav__link:hover{
  color: var(--first-color)
}

.nav__close{
  position: absolute;
  top: 1rem;
  right: 1.5rem;
}

/* Show menu */
.show-menu{
  top: 0;
}

/* Add shadow header */
.shadown-header{
  box-shadow: 0 4px 16px hsla(166, 85%, 8%, .3);
}

/* Active link */
.active-link{
  color: var(--first-color);
}

/*=============== HOME ===============*/
.home__container{
  position: relative;
  padding-top: 3rem;
  row-gap: 0; 
}

.home__images{
  position: relative;
  display: grid;
  justify-items: center;
  justify-self: center;
}

.home__shape{
  width: 280px;
  height: 280px;
  background-color: var(--first-color);
  border-radius: 50%;
  clip-path: inset(50% 0 0 0);
}

.home__images img{
  position: absolute;
}

.home__coffee{
  width: 160px;
  top: -3.5rem;
  rotate: 10deg;
}

.home__splash{
  max-width: initial;
  width: 350px;
  rotate: 10deg;
  left: -3rem;
  bottom: .5rem;
}

.home__bean-1,
.home__bean-2{
  width: 40px;
}

.home__bean-1{
  left: 1.5rem;
  top: 1.5rem;
}

.home__bean-2{
  right: 3.5rem;
  bottom: 6.5rem;
  rotate: -90deg;
  filter: blur(2px);
}

.home__ice-1{
  width: 50px;
  left: 1.5rem;
  bottom: 3rem;
}

.home__ice-2{
  width: 40px;
  top: 4rem;
  right: 1.25rem;
  rotate: 60deg;
}

.home__leaf{
  width: 50px;
  right: 6rem;
  bottom: -1rem;
  rotate: -15deg;
}

.home__sticker{
  position: absolute;
  width: 50px;
  right: .5rem;
  top: 29rem;
  rotate: 15deg;
}

.home__data{
  margin-top: 2.5rem;
  text-align: center;
}






/*=============== BUTTON ===============*/
.button{
  display: inline-flex;
  justify-content: center;
  background-color: var(--first-color);
  color: var(--white-color);
  padding: 1rem 2rem;
  font-weight: var(--font-semi-bold);
  transition: background .4s, box-shadow .4s;
}

.button:hover{
  background-color: var(--first-color-alt);
  box-shadow: 0 8px 24px hsla(166, 85%, 8%, .2);
}

.button-dark{
  background-color: var(--dark-color);
}

.button-dark:hover{
  background-color: var(--dark-color);
}

/*=============== POPULAR ===============*/
.popular{
  background-color: var(--body-white-color);
}

.popular .section__title{
  color: var(--title-color);
}

.popular__swiper{
  padding-top: 1.5rem;
}

.popular__card{
  width: 270px;
  display: grid;
  row-gap: 1.5rem;
}

.popular__images{
  position: relative;
  display: grid;
  justify-items: center;
  justify-self: center;
}

.popular__shape{
  width: 195px;
  height: 195px;
  background-color: var(--first-color);
  border-radius: 50%;
  clip-path: inset(50% 0 0 0);
}

.popular__images img{
  position: absolute;
}

.popular__coffee{
  width: 130px;
  top: -1.5rem;
}

.popular__bean-1{
  width: 30px;
  top: 3rem;
  left: .5rem;
  transition: transform .5s .1s;
}

.popular__bean-2{
  width: 20px;
  right: 2rem;
  bottom: 2rem;
  rotate: 75deg;
  filter: blur(1px);
  transition: transform .5s .1s;
}

.popular__data{
  text-align: center;
}

.popular__name{
  font-size: var(--h1-font-size);
  color: var(--title-color);
  margin-bottom: .5rem;
}

.popular__description{
  margin-bottom: 1.5rem;
}

.popular__card:hover .popular__bean-1{
  transform: translate(-.5rem, -.25rem);
}

.popular__card:hover .popular__bean-2{
  transform: translate(.5rem, -.25rem);
}

/* Swiper class */
.swiper{
  overflow: visible;
  margin-inline: initial;
}

/*=============== ABOUT ===============*/
.about__container{
  row-gap: 3rem;
}

.about__data{
  text-align: center;
}

.about .section__title,
.about__description{
  color: var(--white-color);
  margin-bottom: 1.5rem;
}

.about__images{
  position: relative;
  display: grid;
  place-items: center;
  justify-self: center;
}

.about__shape{
  width: 300px;
  height: 300px;
  background-color: var(--first-color);
  border-radius: 50%;
}

.about__images img{
  position: absolute;
}

.about__coffee{
  width: 280px;
  filter: drop-shadow(0 8px 16px hsla(166, 85%, 8%, .5));
}

.about__leaf-1,
.about__leaf-2{
  width: 50px;
}

.about__leaf-1{
  top: .5rem;
  left: 3.5rem;
  rotate: -105deg;
}

.about__leaf-2{
  top: 7.75rem;
  right: 2.5rem;
  rotate: -15deg;
}

/*=============== PRODUCTS ===============*/
.products{
  background-color: var(--body-first-color);
}

.products .section__title{
  color: var(--dark-color);
}

.products__container{
  grid-template-columns: repeat(2, 1fr);
}

.products__card{
  position: relative;
  background-color: var(--dark-color);
  padding: 1rem .5rem 1.25rem;
}

.products__images{
  position: relative;
  display: grid;
  justify-items: center;
  justify-self: center;
}

.products__shape{
  width: 120px;
  height: 120px;
  background-color: var(--first-color);
  border-radius: 50%;
  clip-path: inset(50% 0 0 0);
}

.products__images img{
  position: absolute;
}

.products__coffee{
  width: 80px;
  top: 0;
  transition: transform .4s;
}

.products__ice-1{
  width: 30px;
  left: .5rem;
  bottom: 0;
  transition: transform .5s .1s;
}

.products__ice-2{
  width: 20px;
  top: 3.25rem;
  right: .75rem;
  rotate: 60deg;
  transition: .5s .1s;
}

.products__data{
  margin-top: 1.25rem;
}

.products__name{
  color: var(--white-color);
  font-size: var(--h3-font-size);
  margin-bottom: .75rem;
}

.products__price{
  color: var(--first-color);
  font-size: var(--h3-font-size);
  font-weight: var(--font-medium);
}

.products__button{
  position: absolute;
  right: .5rem;
  bottom: 1.25rem;
  width: 32px;
  height: 32px;
  background-color: var(--first-color);
  color: var(--dark-color);
  font-size: 1.5rem;
  border-radius: 50%;
  box-shadow: 0 4px 8px hsla(166, 85%, 8%, .4);
  display: grid;
  place-items: center;
  cursor: pointer;
}

.products__card:hover .products__coffee{
  transform: translateY(-.25rem);
}

.products__card:hover .products__ice-1{
  transform: translate(-.25rem, .25rem);
}

.products__card:hover .products__ice-2{
  transform: translate(-.5rem, -.5rem);
}

/*=============== CONTACT ===============*/
.contact .section__title{
  color: var(--white-color);
}

.contact__container,
.contact__info{
  row-gap: 2rem;
}

.contact__info{
  color: var(--white-color);
  text-align: center;
}

.contact__title{
  font-size: var(--h1-font-size);
  margin-bottom: .5rem;
}

.contact__social{
  display: flex;
  justify-content: center;
  column-gap: 1rem;
}

.contact__social-link{
  font-size: 1.5rem;
  color: var(--first-color);
  transition: transform .4s;
}

.contact__social-link:hover{
  transform: translateY(-.25rem);
}

.contact__address{
  font-size: normal;
}

.contact__map{
  color: var(--first-color);
  display: inline-flex;
  align-items: center;
  column-gap: .5rem;
  margin-top: .5rem;
  font-size: 1rem;
}

.contact__map span{
  font-size: var(--small-font-size);
  font-weight: var(--font-semi-bold);
}

.contact__images{
  position: relative;
  display: grid;
  justify-items: center;
  margin-top: 3rem;
}

.contact__shape{
  width: 300px;
  height: 300px;
  background-color: var(--first-color);
  border-radius: 50%;
}

.contact__delivery{
  width: 230px;
  position: absolute;
  top: -2.5rem;
  mask-image: linear-gradient(to bottom,
              var(--first-color) 80%,
              transparent 100%);
}

/*=============== FOOTER ===============*/
.footer{
  background-color: var(--body-first-color);
  padding-block: 4rem 2rem;
}

.footer__container{
  row-gap: 3rem;
}

.footer__title{
  font-size: var(--h2-font-size);
  color: var(--dark-color);
  margin-bottom: 1rem;
}

.footer__social,
.footer__pay,
.footer__form{
  display: flex;
  column-gap: 1rem;
}

.footer__social-link{
  font-size: 1.5rem;
  color: var(--dark-color);
  transition: transform .4s;
}

.footer__social-link:hover{
  transform: translateY(-.25rem);
}

.footer__pay-card{
  width: 30px;
}

.footer__form{
  background-color: var(--dark-color);
  padding: .5rem;
}

.footer__input{
  width: 100%;
  background: transparent;
  padding-left: .75rem;
  color: var(--white-color);
  font-weight: var(--font-semi-bold);
}

.footer__input::placeholder{
  color: var(--white-color);
}

.footer__button{
  padding: .75rem 1.5rem;
  color: var(--dark-color);
  cursor: pointer;
}

.footer__copy{
  display: block;
  margin-top: 4rem;
  color: var(--dark-color);
  text-align: center;
  font-size: var(--small-font-size);
}

/*=============== SCROLL BAR ===============*/
::-webkit-scrollbar{
  width: .6rem;
  background-color: hsl(166, 20%, 30%);
}

::-webkit-scrollbar-thumb{
  background-color: hsl(166, 20%, 40%);
}

::-webkit-scrollbar-thumb:hover{
  background-color: hsl(166, 20%, 50%);
}

/*=============== SCROLL UP ===============*/
.scrollup{
  position: fixed;
  right: 1rem;
  bottom: -500%;
  background-color: var(--body-color);
  box-shadow: 0 4px 8px hsla(166, 85%, 8%, .4);
  color: var(--white-color);
  display: inline-flex;
  padding: 6px;
  font-size: 1.25rem;
  z-index: var(--z-tooltip);
  transition: bottom .4s, transform .4s;
}

.scrollup:hover{
  transform: translateY(-.5rem);
}

/* Show Scroll Up */
.show-scroll{
  bottom: 3rem;
}

/*=============== BREAKPOINTS ===============*/
/* For small devices */
@media screen and (max-width: 330px){
  .container{
    margin-inline: 1rem;
  }

  .section__title{
    font-size: 2rem;
  }

  .home__title{
    font-size: 3.5rem;
  }
  .home__shape{
    width: 250px;
    height: 250px;
  }
  .home__coffee{
    width: 145px;
  }
  .home__splash{
    width: 310px;
  }
  .home__sticker{
    top: 25rem;
  }

  .about__shape{
    width: 250px;
    height: 250px;
  }
  .about__coffee{
    width: 240px;
  }

  .products__container{
    grid-template-columns: 160px;
    justify-content: center;
  }

  .contact__shape{
    width: 250px;
    height: 250px;
  }
  .contact__delivery{
    width: 190px;
  }
}

/* For medium devices */
@media screen and (min-width: 576px){
  .home__container,
  .about__container{
    grid-template-columns: 400px;
    justify-content: center;
  }

  .products__container{
    grid-template-columns: repeat(2, 160px);
    justify-content: center;
  }

  .footer__form{
    width: 360px;
  }
}

@media screen and (min-width:768px){
  .popular__swiper{
    width: 850px;
    overflow-x: clip;
    justify-self: center;
  }

  .products__container{
    grid-template-columns: repeat(3, 160px);
  }

  .contact__container{
    justify-content: center;
  }
  .contact__info{
    grid-template-columns: repeat(2, 1fr);
    justify-content: center;
    column-gap: 6rem;
  }

  .footer__container{
    grid-template-columns: repeat(2, 1fr);
    justify-items: center;
  }
  .footer div:nth-child(3){
    grid-column: 1/3;
  }
  .footer__title{
    text-align: center;
  }
}

/* For large devices */
@media screen and (min-width: 1150px){
  .container{
    margin-inline: auto;
  }

  .section{
    padding-block: 7rem 5rem;
  }
  .section__title{
    margin-bottom: 4rem;
  }

  .nav{
    height: calc(var(--header-height) + 2rem);
  }
  .nav__toggle,
  .nav__close{
    display: none;
  }
  .nav__list{
    flex-direction: row;
    column-gap: 4rem;
  }
  .nav__link{
    font-size: var(--normal-font-size);
  }

  .home__container{
    grid-template-columns: 970px;
    max-width: 970px;
    padding-top: 2.5rem;
  }
  .home__images{
    transform: translate(1rem, -2rem);
  }
  .home__shape{
    width: 490px;
    height: 490px;
  }
  .home__coffee{
    width: 280px;
    top: -6rem;
  }
  .home__splash{
    width: 615px;
    left: -5rem;
    bottom: .75rem;
  }
  .home__bean-1,
  .home__bean-2{
    width: 70px;
  }
  .home__bean-1{
    left: 3rem;
    top: 3.5rem;
  }
  .home__bean-2{
    bottom: 10.75rem;
    right: 6.5rem;
  }
  .home__ice-1{
    width: 90px;
    left: 2.5rem;
    bottom: 5rem;
  }
  .home__ice-2{
    width: 70px;
    top: 6.5rem;
    right: 2rem;
  }
  .home__leaf{
    width: 90px;
    right: 10rem;
    bottom: -2.5rem;
  }
  .home__data{
    position: absolute;
    top: 20rem;
    left: 0;
    width: 230px;
    text-align: initial;
    margin-top: 0;
  }
  .home__description{
    margin-bottom: 6rem;
  }
  .home__sticker{
    width: 150px;
    top: 23rem;
    right: 0;
  }

  .popular__container{
    padding-bottom: 2rem;
  }
  .popular__swiper{
    width: 1000px;
  }
  .popular__card{
    width: 280px;
  }
  .popular__shape{
    width: 280px;
    height: 280px;
  }
  .popular__coffee{
    width: 185px;
    top: -2rem;
  }
  .popular__bean-1{
    width: 40px;
    top: 4rem;
    left: .75rem;
  }
  .popular__bean-2{
    width: 30px;
    right: 2.5rem;
    bottom: 2.5rem;
  }

  .about__container{
    grid-template-columns: 430px 500px;
    align-items: center;
    column-gap: 6rem;
    padding-block: 2rem;
  }
  .about__data,
  .about .section__title{
    text-align: initial;
  }
  .about__description{
    margin-bottom: 4rem;
  }
  .about__shape{
    width: 500px;
    height: 500px;
  }
  .about__coffee{
    width: 480px;
  }
  .about__leaf-1,
  .about__leaf-2{
    width: 85px;
  }
  .about__leaf-1{
    top: .75rem;
    left: 6rem;
  }
  .about__leaf-2{
    top: 13rem;
    right: 3.5rem;
  }

  .products__container{
    grid-template-columns: repeat(3, 250px);
    gap: 5rem;
    padding-bottom: 2rem;
  }
  .products__card{
    padding: 1.5rem 1rem 2rem;
  }
  .products__shape{
    width: 200px;
    height: 200px;
  }
  .products__coffee{
    width: 130px;
  }
  .products__ice-1{
    width: 50px;
    left: .75rem;
  }
  .products__ice-2{
    width: 30px;
    top: 5.5rem;
    right: 1.5rem;
  }
  .products__data{
    margin-top: 1.5rem;
  }
  .products__name,
  .products__price{
    font-size: var(--h2-font-size);
  }
  .products__button{
    right: 1rem;
    bottom: 2rem;
    width: 36px;
    height: 36px;
  }

  .contact .section__title{
    font-size: var(--biggest-font-size);
  }
  .contact__container{
    grid-template-columns: repeat(3, max-content);
    align-items: flex-start;
    column-gap: 3rem;
  }
  .contact__info{
    grid-template-columns: max-content;
    row-gap: 6rem;
    margin-top: 7rem;
  }
  .contact__info:nth-child(2){
    order: 2;
  }
  .contact__title{
    font-size: var(--h2-font-size);
    margin-bottom: 1rem;
  }
  .contact__social{
    column-gap: 1.5rem;
  }
  .contact__images{
    margin-top: 0;
  }
  .contact__shape{
    width: 500px;
    height: 500px;
  }
  .contact__delivery{
    width: 380px;
    top: -3.5rem;
  }

  .footer__container{
    grid-template-columns: repeat(3, 1fr);
  }
  .footer__container div:nth-child(3){
   grid-column: initial; 
  }
  .footer__container div:nth-child(2){
    order: 1;
    justify-self: end;
  }
  .footer__container div:nth-child(1){
    justify-self: start;
  }
  .footer__social,
  .footer__pay{
   margin-inline: auto;
   justify-content: center;
  }
  .footer__copy{
    margin-top: 5rem;
  }

  .scrollup{
    right: 3rem;
  }
}

/* For 2K resolutions (2048 x 1152, 2048 x 1536) */
@media screen and (min-width: 2048px){
  body{
    zoom: 1.3;
  }
}
        /* HEADER FIXED */
        .header {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 70px;
            background: hsl(166, 56%, 18%);
            z-index: 1001;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        
        /* CART BAR STYLING */
        .cart-bar {
            position: fixed;
            top: 70px;
            left: 0;
            right: 0;
            z-index: 1000;
            background: #fff;
            border-bottom: 1px solid #eee;
            padding: 8px 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .cart-bar-container {
            max-width: 1120px;
            margin: 0 auto;
            padding: 0 1rem;
            display: flex;
            gap: 15px;
            align-items: center;
            overflow-x: auto;
            scrollbar-width: thin;
        }
        
        .cart-bar-container::-webkit-scrollbar {
            height: 4px;
        }
        
        .cart-bar-container::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        .cart-bar-container::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 2px;
        }
        
        .cart-item {
            display: flex;
            align-items: center;
            gap: 10px;
            border-right: 1px solid #f0f0f0;
            padding-right: 15px;
            flex-shrink: 0;
            padding: 5px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .cart-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            background: #f9f9f9;
        }
        
        .cart-item:last-child {
            border-right: none;
        }
        
        .cart-item img {
            width: 50px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e0e0e0;
        }
        
        .cart-item-details {
            flex: 1;
            line-height: 1.2;
        }
        
        .cart-item-name {
            font-weight: 600;
            font-size: 0.9rem;
            color: #333;
            margin-bottom: 2px;
        }
        
        .cart-item-info {
            font-size: 0.8rem;
            color: #666;
        }
        
        .remove-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            background: #ff4757;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .remove-btn:hover {
            background: #ff3742;
            transform: scale(1.1);
        }
        
        .remove-btn img {
            width: 14px;
            height: 14px;
            filter: brightness(0) invert(1);
        }
        
        .cart-actions {
            margin-left: auto;
            display: flex;
            gap: 10px;
            align-items: center;
            padding-left: 15px;
            border-left: 2px solid #e0e0e0;
        }
        
        .cart-total {
            font-weight: 700;
            color: hsl(166, 80%, 40%);
            font-size: 0.9rem;
            margin-right: 10px;
        }
        
        .checkout-btn {
            padding: 8px 16px;
            background: hsl(166, 80%, 40%);
            color: #fff;
            border-radius: 20px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            white-space: nowrap;
        }
        
        .checkout-btn:hover {
            background: hsl(166, 78%, 38%);
            transform: translateY(-1px);
        }
        
        /* LOGIN BUTTON STYLING */
        .nav__link.login-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 1rem;
            height: 100%;
        }
        
        .nav__link.login-btn img {
            width: 28px;
            height: 28px;
            transition: transform 0.3s ease;
        }
        
        .nav__link.login-btn:hover img {
            transform: scale(1.1);
        }
        
        /* MAIN CONTENT ADJUSTMENT */
        .main {
            margin-top: 70px; /* Sesuaikan dengan tinggi header */
        }
        
        /* Jika ada cart bar, tambahkan margin */
        .main.with-cart {
            margin-top: 120px; /* Header + Cart bar */
        }
        
        /* HOME SECTION ADJUSTMENTS */
        .home__title {
            color: var(--white-color);
            font-size: 8.5rem;
            font-weight: var(--font-semi-bold);
            text-align: center;
            margin-bottom: 1rem;
        }
        
        .home__description {
            color: var(--white-color);
            margin-bottom: 1.5rem;
            text-align: center;
            line-height: 1.6;
        }
        
        /* PRODUCTS SECTION IMPROVEMENTS */
        .products__card {
            position: relative;
            background-color: var(--dark-color);
            padding: 1.5rem 1rem 2rem;
            border-radius: 15px;
            transition: transform 0.3s ease;
        }
        
        .products__card:hover {
            transform: translateY(-5px);
        }
        
        .products__button {
            position: absolute;
            right: 1rem;
            bottom: 1.5rem;
            width: 36px;
            height: 36px;
            background-color: var(--first-color);
            color: var(--dark-color);
            font-size: 1.25rem;
            border-radius: 50%;
            border: none;
            box-shadow: 0 4px 8px hsla(166, 85%, 8%, .4);
            display: grid;
            place-items: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .products__button:hover {
            background-color: var(--first-color-alt);
            transform: scale(1.1);
        }
        
        /* RESPONSIVE IMPROVEMENTS */
        @media screen and (max-width: 768px) {
            .cart-item {
                min-width: 180px;
            }
            
            .cart-item img {
                width: 40px;
                height: 50px;
            }
            
            .cart-item-name {
                font-size: 0.8rem;
            }
            
            .cart-item-info {
                font-size: 0.75rem;
            }
            
            .home__title {
                font-size: 4rem;
            }
        }
        
        @media screen and (max-width: 480px) {
            .cart-bar-container {
                padding: 0 0.5rem;
                gap: 10px;
            }
            
            .cart-item {
                min-width: 160px;
                padding: 3px;
            }
            
            .checkout-btn {
                padding: 6px 12px;
                font-size: 0.8rem;
            }
        }
    </style>
</head>

<body>

<body <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin') echo 'class="admin-logged-in"'; ?>>

    <!-- ========== PASTE HTML ADMIN BAR DI SINI ========== -->
    <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    <div class="admin-bar">
        <div class="admin-bar-left">
            <div class="admin-bar-badge">
                <i class="ri-shield-star-fill"></i>
                ADMIN MODE
            </div>
            <div class="admin-bar-info">
                Logged in as: <strong><?= htmlspecialchars($_SESSION['admin_username']) ?></strong>
            </div>
        </div>
        <div class="admin-bar-right">
            <a href="admin/dashboard.php" class="admin-bar-btn dashboard">
                <i class="ri-dashboard-line"></i>
                Dashboard
            </a>
            <a href="admin/logout.php" class="admin-bar-btn logout">
                <i class="ri-logout-box-line"></i>
                Logout
            </a>
        </div>
    </div>
    <?php endif; ?>
    <!-- ========== AKHIR HTML ADMIN BAR ========== -->

    <!--==================== HEADER ====================-->
    <header class="header" id="header">
        <nav class="nav container">
            <a href="#" class="nav__logo">SASTRA COFFEE</a>
            
            <div class="nav__menu" id="nav-menu">
               <ul class="nav__list">
    <li>
        <a href="#home" class="nav__link active-link">HOME</a>
    </li>
    <li>
        <a href="#popular" class="nav__link">POPULAR</a>
    </li>
    <li>
        <a href="#about" class="nav__link">ABOUT US</a>
    </li>
    <li>
        <a href="#products" class="nav__link">PRODUCTS</a>
    </li>
    <li>
        <a href="#contact" class="nav__link">CONTACT</a>
    </li>
    
    <?php if ($is_logged_in): ?>
        <!-- USER SUDAH LOGIN -->
        <li style="display: flex; align-items: center; gap: 10px; border-left: 1px solid rgba(255,255,255,0.2); padding-left: 1rem;">
            <span style="color: var(--white-color); font-size: 0.9rem; display: flex; align-items: center; gap: 5px;">
                <i class="ri-user-fill"></i><?php echo htmlspecialchars($username); ?>
            </span>
            <a href="logout.php" style="padding: 0.5rem 1rem; background: var(--first-color); border-radius: 20px; margin: 0; font-size: 0.8rem; color: white; text-decoration: none; transition: all 0.3s ease; display: flex; align-items: center; gap: 5px;">
                <i class="ri-logout-box-line"></i> Logout
            </a>
        </li>
    <?php else: ?>
        <!-- USER BELUM LOGIN -->
        <li>
            <a href="login.php" class="nav__link login-btn" title="Login">
                <img src="assets/img/login1.png" alt="Login">
            </a>
        </li>
    <?php endif; ?>
</ul>
                <!-- Close button -->
                <div class="nav__close" id="nav-close">
                    <i class="ri-close-large-line"></i>
                </div>
            </div>

            <!-- Toggle button -->
            <div class="nav__toggle" id="nav-toggle">
                <i class="ri-apps-2-fill"></i>
            </div>
        </nav>
    </header>

    <!-- CART BAR (tampil di bawah navbar) -->
    <?php if (!empty($_SESSION['cart'])): 
        $cart_total = 0;
        $cart_items = 0;
        foreach ($_SESSION['cart'] as $item) {
            $cart_total += $item['harga'] * $item['qty'];
            $cart_items += $item['qty'];
        }
    ?>
    <div class="cart-bar">
        <div class="cart-bar-container">
            <?php foreach ($_SESSION['cart'] as $cid => $item): ?>
            <div class="cart-item">
                <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['nama']) ?>">
                <div class="cart-item-details">
                    <div class="cart-item-name"><?= htmlspecialchars($item['nama']) ?></div>
                    <div class="cart-item-info">
                        <?= $item['qty'] ?> pcs | Rp <?= number_format($item['harga'], 0, ',', '.') ?>
                    </div>
                </div>
                <a href="?action=remove&id=<?= $cid ?>" class="remove-btn" title="Hapus item">
                    <i class="ri-delete-bin-line"></i>
                </a>
            </div>
            <?php endforeach; ?>
            
            <div class="cart-actions">
                <div class="cart-total">
                    Total: Rp <?= number_format($cart_total, 0, ',', '.') ?> (<?= $cart_items ?> items)
                </div>
                <a href="detail.php" class="checkout-btn">
                    <i class="ri-shopping-cart-line"></i> Checkout
                </a>
            </div>
        </div>
    </div>
    <script>
        // Adjust main margin when cart bar is present
        document.querySelector('.main').classList.add('with-cart');
    </script>
    <?php endif; ?>

    <!--==================== MAIN ====================-->
    <main class="main">
        <!--==================== HOME ====================-->
        <section class="home section" id="home">
            <div class="home__container container grid">
                <h1 class="home__title">SASTRA COFFEE</h1>

                <div class="home__images">
                    <div class="home__shape"></div>
                    <img src="assets/img/home-splash.png" alt="image" class="home__splash">
                    <img src="assets/img/bean-img.png" alt="image" class="home__bean-2">
                    <img src="assets/img/home-coffee.png" alt="image" class="home__coffee">
                    <img src="assets/img/bean-img.png" alt="image" class="home__bean-1">
                    <img src="assets/img/ice-img.png" alt="image" class="home__ice-1">
                    <img src="assets/img/ice-img.png" alt="image" class="home__ice-2">
                    <img src="assets/img/leaf-img.png" alt="image" class="home__leaf">
                </div>

                <img src="assets/img/home-sticker.svg" alt="image" class="home__sticker">
                
                <div class="home__data">
                    <p class="home__description">
                        Welcome to SASTRA COFFEE, where coffee is pure passion. 
                        From bean to cup, we are dedicated to delivering 
                        excellence in every sip. Join us on a journey of 
                        flavor and quality, crafted with love to create the 
                        ultimate coffee experience.
                    </p>
                    <a href="#about" class="button">Learn More</a>
                </div>
            </div>
        </section>

        <!--==================== POPULAR ====================-->
        <section class="popular section" id="popular">
            <div class="popular__container container">
                <h2 class="section__title">POPULAR <br> CREATIONS</h2>

                <div class="popular__swiper swiper">
                    <div class="swiper-wrapper">
                        <?php
                        // Reset result pointer untuk popular section
                        mysqli_data_seek($result, 0);
                        
                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                $harga_awal = (float)$row['harga_produk'];
                                $harga_diskon = $harga_awal;
                        ?>
                        <article class="popular__card swiper-slide">
                            <div class="popular__images">
                                <div class="popular__shape"></div>
                                <img src="assets/img/bean-img.png" alt="image" class="popular__bean-1">
                                <img src="assets/img/bean-img.png" alt="image" class="popular__bean-2">
                                <img src="assets/img/products-coffee-<?php echo $row['id_produk']; ?>.png" 
                                     alt="<?php echo htmlspecialchars($row['nama_produk']); ?>" 
                                     class="popular__coffee">
                            </div>

                            <div class="popular__data">
                                <h2 class="popular__name"><?php echo htmlspecialchars($row['nama_produk']); ?></h2>

                                <p class="popular__description">
                                    <?php echo !empty($row['identitas_produk']) ? htmlspecialchars($row['identitas_produk']) : "Indulge in the simplicity of our delicious coffee"; ?>
                                </p>

                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="id_produk" value="<?php echo $row['id_produk']; ?>">
                                    <input type="hidden" name="nama_produk" value="<?php echo htmlspecialchars($row['nama_produk']); ?>">
                                    <input type="hidden" name="harga_produk" value="<?php echo $harga_diskon; ?>">
                                    <input type="hidden" name="image" value="assets/img/products-coffee-<?php echo $row['id_produk']; ?>.png">
                                    <input type="hidden" name="qty" value="1">
                                    <button type="submit" name="add_to_cart" class="button button-dark">
                                        <i class="ri-shopping-bag-line"></i> 
                                        Order now: Rp <?php echo number_format($harga_diskon, 0, ',', '.'); ?>
                                    </button>
                                </form>
                            </div>
                        </article>
                        <?php
                            }
                        } else {
                            echo "<p>Tidak ada produk tersedia.</p>";
                        }
                        ?>
                    </div>
                </div>
            </div>
        </section>

        <!--==================== ABOUT ====================-->
        <section class="about section" id="about">
            <div class="about__container container grid">
                <div class="about__data">
                    <h2 class="section__title">LEARN MORE <br> ABOUT US</h2>

                    <p class="about__description">
                        Welcome to SASTRA COFFEE, where coffee is pure passion. 
                        From bean to cup, we are dedicated to delivering 
                        excellence in every sip. Join us on a journey of 
                        flavor and quality, crafted with love to create the 
                        ultimate coffee experience.
                    </p>

                    <a href="#popular" class="button">The Best Coffees</a>
                </div>

                <div class="about__images">
                    <div class="about__shape"></div>
                    <img src="assets/img/leaf-img.png" alt="image" class="about__leaf-1">
                    <img src="assets/img/leaf-img.png" alt="image" class="about__leaf-2">
                    <img src="assets/img/about-coffee.png" alt="image" class="about__coffee">
                </div>
            </div>
        </section>

        <!--==================== PRODUCTS ====================-->
        <!--==================== PRODUCTS ====================-->
<section class="products section" id="products">
    <h2 class="section__title">THE MOST <br> REQUESTED</h2>

    <div class="products__container container grid">
        <?php
        // Reset result pointer untuk products section
        mysqli_data_seek($result, 0);
        $counter = 1;
        
        while ($product = mysqli_fetch_assoc($result)) {
            $harga_awal = (float)$product['harga_produk'];
            $harga_diskon = $harga_awal;
            
            // Determine the image source based on the counter
            if ($counter >= 7 && $counter <= 12) {
                $ice_image = "assets/img/ice-img.png";
                $cinta_image = "assets/img/ice-img.png";
            } else {
                $ice_image = "assets/img/ice-img.png";
                $cinta_image = "assets/img/ice-img.png";
            }
        ?>
        <article class="products__card">
            <div class="products__images">
                <div class="products__shape"></div>
                <img src="<?php echo $ice_image; ?>" alt="image" class="products__ice-1">
                <img src="<?php echo $cinta_image; ?>" alt="image" class="products__ice-2">
                <img src="assets/img/products-coffee-<?php echo $counter; ?>.png" alt="image" class="products__coffee">
            </div>

            <div class="products__data">
                <h3 class="products__name"><?php echo htmlspecialchars($product['nama_produk']); ?></h3>
                <span class="products__price">Rp <?php echo number_format($product['harga_produk'], 0, ',', '.'); ?></span>

                <form method="post" style="display: inline;">
                    <input type="hidden" name="id_produk" value="<?php echo $product['id_produk']; ?>">
                    <input type="hidden" name="nama_produk" value="<?php echo htmlspecialchars($product['nama_produk']); ?>">
                    <input type="hidden" name="harga_produk" value="<?php echo $harga_diskon; ?>">
                    <input type="hidden" name="image" value="assets/img/products-coffee-<?php echo $counter; ?>.png">
                    <input type="hidden" name="qty" value="1">
                    
                    <!-- PERBAIKAN: Icon keranjang yang benar -->
                    <button type="submit" name="add_to_cart" class="products__button" title="Add to Cart">
                        <i class="ri-shopping-cart-line"></i>
                    </button>
                </form>
            </div>
        </article>
        <?php
            $counter++;
            if ($counter > 12) $counter = 1; // Reset counter after 12
        }
        ?>
    </div>
</section>

        <!--==================== CONTACT ====================-->
        <section class="contact section" id="contact">
            <h2 class="section__title">CONTACT US</h2>

            <div class="contact__container container grid">
                <div class="contact__info grid">
                    <div>
                        <h3 class="contact__title">Write US</h3>
                        <div class="contact__social">
                            <a href="#" target="_blank" class="contact__social-link">
                                <i class="ri-whatsapp-fill"></i>
                            </a>
                            <a href="#" target="_blank" class="contact__social-link">
                                <i class="ri-messenger-fill"></i>
                            </a>
                            <a href="#" target="_blank" class="contact__social-link">
                                <i class="ri-telegram-2-fill"></i>
                            </a>
                        </div>
                    </div>
                    
                    <div>
                        <h3 class="contact__title">Location</h3>
                        <address class="contact__address">
                            Venture Il'forsafen <br>
                            Jion- X332
                        </address>
                        <a href="#" class="contact__map">
                            <i class="ri-map-pin-fill"></i>
                            <span>View On Map</span>
                        </a>
                    </div>
                </div>

                <div class="contact__info grid">
                    <div>
                        <h3 class="contact__title">Delivery</h3>
                        <address class="contact__address">
                            +123-456-7890 <br>
                            +17-7013
                        </address>
                    </div>

                    <div>
                        <h3 class="contact__title">Attention</h3>
                        <address class="contact__address">
                            Monday - Saturday <br>
                            9AM - 10PM
                        </address>
                    </div>
                </div>

                <div class="contact__images">
                    <div class="contact__shape"></div>
                    <img src="assets/img/contact-delivery.png" alt="image" class="contact__delivery">
                </div>
            </div>
        </section>
    </main>

    <!--==================== FOOTER ====================-->
    <footer class="footer">
        <div class="footer__container container grid">
            <div>
                <h3 class="footer__title">Social</h3>
                <div class="footer__social">
                    <a href="https://www.facebook.com/" target="_blank" class="footer__social-link">
                        <i class="ri-facebook-circle-fill"></i>
                    </a>
                    <a href="https://www.instagram.com/" target="_blank" class="footer__social-link">
                        <i class="ri-instagram-fill"></i>
                    </a>
                    <a href="https://twitter.com/" target="_blank" class="footer__social-link">
                        <i class="ri-twitter-x-line"></i>
                    </a>
                </div>
            </div>
            
            <div>
                <h3 class="footer__title">Payment Methods</h3>
                <div class="footer__pay">
                    <img src="assets/img/footer-card-1.png" alt="image" class="footer__pay-card">
                    <img src="assets/img/footer-card-2.png" alt="image" class="footer__pay-card">
                    <img src="assets/img/footer-card-3.png" alt="image" class="footer__pay-card">
                    <img src="assets/img/footer-card-4.png" alt="image" class="footer__pay-card">
                </div>
            </div>
            
            <div>
                <h3 class="footer__title">Subscribe For Discounts</h3>
                <form action="" class="footer__form">
                    <input type="email" placeholder="Email" class="footer__input">
                    <button type="submit" class="footer__button button">Subscribe</button>
                </form>
            </div>
        </div>

        <span class="footer__copy">
            &#169; All Rights Reserved By SASTRA COFFEE
        </span>
    </footer>
    <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!--=============== FAVICON ===============-->
    <link rel="shortcut icon" href="assets/img/favicon.png" type="image/x-icon">
    
    <!--=============== REMIXICONS (perbaikan link) ===============-->
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.3.0/fonts/remixicon.css" rel="stylesheet">
    
    <!--=============== SWIPER CSS ===============-->
    <link rel="stylesheet" href="assets/css/swiper-bundle.min.css">
    
    <!--=============== CSS ===============-->
    <link rel="stylesheet" href="assets/css/styles.css">
    
    <title>SASTRA COFFEE - Premium Coffee Experience</title>

     <style>
        /* Admin Bar - hanya muncul untuk admin */
        .admin-bar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 12px 20px;
            z-index: 9999;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        
        .admin-bar-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .admin-bar-badge {
            background: #e74c3c;
            padding: 5px 12px;
            border-radius: 5px;
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .admin-bar-info {
            font-size: 0.9rem;
        }
        
        .admin-bar-right {
            display: flex;
            gap: 10px;
        }
        
        .admin-bar-btn {
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .admin-bar-btn.dashboard {
            background: hsl(166, 80%, 40%);
            color: white;
        }
        
        .admin-bar-btn.dashboard:hover {
            background: hsl(166, 78%, 35%);
            transform: translateY(-2px);
        }
        
        .admin-bar-btn.logout {
            background: rgba(255,255,255,0.1);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
        }
        
        .admin-bar-btn.logout:hover {
            background: #e74c3c;
            border-color: #e74c3c;
        }
        
        /* Adjust layout when admin bar present */
        body.admin-logged-in .header {
            top: 48px;
        }
        
        body.admin-logged-in .main {
            margin-top: 118px;
        }
        
        body.admin-logged-in .cart-bar {
            top: 118px;
        }
        
        body.admin-logged-in .main.with-cart {
            margin-top: 168px;
        }
        
        @media (max-width: 768px) {
            .admin-bar {
                flex-direction: column;
                gap: 10px;
                padding: 10px;
            }
            
            .admin-bar-left,
            .admin-bar-right {
                width: 100%;
                justify-content: center;
            }
            
            body.admin-logged-in .header {
                top: 96px;
            }
            
            body.admin-logged-in .main {
                margin-top: 166px;
            }
        }
    </style>
    <!-- ========== AKHIR CSS ADMIN BAR ========== -->
    
</head>

    <!--========== SCROLL UP ==========-->
    <a href="#" class="scrollup" id="scroll-up">
        <i class="ri-arrow-up-line"></i>
    </a>

    <!--=============== SCROLLREVEAL ===============-->
    <script src="assets/js/scrollreveal.min.js"></script>

    <!--=============== SWIPER JS ===============-->
    <script src="assets/js/swiper-bundle.min.js"></script>

    <!--=============== MAIN JS ===============-->
    <script src="assets/js/main.js"></script>

    <script>
    // Smooth scroll untuk cart bar
    document.addEventListener('DOMContentLoaded', function() {
        const cartBar = document.querySelector('.cart-bar-container');
        if (cartBar) {
            // Auto scroll ke kanan jika ada banyak item
            const totalWidth = Array.from(cartBar.children).reduce((total, child) => {
                return total + child.offsetWidth + 15; // 15px gap
            }, 0);
            
            if (totalWidth > cartBar.offsetWidth) {
                cartBar.scrollLeft = totalWidth - cartBar.offsetWidth;
            }
        }
    });
    </script>
</body>
</html>