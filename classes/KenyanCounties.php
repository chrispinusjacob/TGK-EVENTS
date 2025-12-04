<?php

class KenyanCounties {
    
    public static function getAll() {
        return [
            'Baringo',
            'Bomet',
            'Bungoma',
            'Busia',
            'Elgeyo-Marakwet',
            'Embu',
            'Garissa',
            'Homa Bay',
            'Isiolo',
            'Kajiado',
            'Kakamega',
            'Kericho',
            'Kiambu',
            'Kilifi',
            'Kirinyaga',
            'Kisii',
            'Kisumu',
            'Kitui',
            'Kwale',
            'Laikipia',
            'Lamu',
            'Machakos',
            'Makueni',
            'Mandera',
            'Marsabit',
            'Meru',
            'Migori',
            'Mombasa',
            'Murang\'a',
            'Nairobi',
            'Nakuru',
            'Nandi',
            'Narok',
            'Nyamira',
            'Nyandarua',
            'Nyeri',
            'Samburu',
            'Siaya',
            'Taita-Taveta',
            'Tana River',
            'Tharaka-Nithi',
            'Trans Nzoia',
            'Turkana',
            'Uasin Gishu',
            'Vihiga',
            'Wajir',
            'West Pokot'
        ];
    }
    
    public static function getCount() {
        return count(self::getAll());
    }
    
    public static function exists($county) {
        return in_array($county, self::getAll());
    }
}