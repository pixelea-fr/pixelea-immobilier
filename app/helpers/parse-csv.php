<?php
function parseImportLine($line) {
    // Définir le délimiteur utilisé dans la ligne
    $delimiter = '!#';

    // Diviser la ligne en utilisant le délimiteur
    $data = explode($delimiter, $line);

    // Retirer les valeurs vides du tableau résultant
    $data = array_filter($data, function($value) {
        return $value !== '';
    });

    // Réindexer le tableau pour avoir des indices numériques
    $data = array_values($data);

    return $data;
}
function parseImportFileCsv($csvFile) {

    $handle = fopen($csvFile, 'r');
    $data=array();
    if ($handle !== false) {
        while (($line = fgets($handle)) !== false) {
            $parsedData = parseImportLine($line);
            // Faire quelque chose avec les données (par exemple, les afficher)
            $data[] = $parsedData;
        }

        fclose($handle);
    }
    return $data;
}

function csv_string_to_array($input_string, $delimiter ='!#' ) {
   
    $lines = explode("\n", $input_string); // Diviser les lignes
    $result = array();

    foreach ($lines as $line) {
        $array = explode($delimiter, $line);

        // Supprimer les guillemets doubles supplémentaires et convertir en UTF-8
        $utf8_array = array_map(function($element) {
            $clean_element = str_replace('"', '', $element); // Supprimer les guillemets doubles supplémentaires
 
            return mb_convert_encoding($clean_element, 'UTF-8', 'ISO-8859-1');
        }, $array);

        $result[] = $utf8_array;
    }

    return $result;
}

function replaceKeysByJsonData($inputArray, $jsonMapping) {
        $result = array();
    
        foreach ($inputArray as $key => $value) {
            // Convertir la clé du tableau en entier et ajouter 1 pour correspondre aux clés du JSON
            $keyInt = intval($key) + 1;
    
            // Vérifier si la clé ajustée existe dans le JSON de mapping
            if (isset($jsonMapping[$keyInt])) {
                // Utiliser la clé ajustée du JSON pour remplacer la clé du tableau
                $newKey = $jsonMapping[$keyInt];
                $result[$newKey] = $value;
            } else {
                // Si la clé n'existe pas dans le JSON, conserver la clé existante
                $result[$key] = $value;
            }
        }
    
        return $result;
    }
