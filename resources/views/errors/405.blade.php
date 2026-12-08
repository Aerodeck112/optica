@extends('errors::minimal')

@php($hu = app()->getLocale() === 'hu')
@section('title', $hu ? 'Az oldal nem nyitható meg közvetlenül' : 'Pagina nu se poate deschide direct')
@section('code', '405')
@section('message', $hu
    ? 'Ez a cím csak űrlapból vagy a felületen belüli gombból érhető el. Térjen vissza a főoldalra, és ismételje meg a műveletet.'
    : 'Această adresă se folosește doar dintr-un formular sau dintr-un buton al aplicației, nu direct din browser. Reveniți la pagina principală și repetați acțiunea.')
