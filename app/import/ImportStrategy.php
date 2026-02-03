<?php
// Interface de la stratégie d'import
interface ImportStrategy {
    public function import($file);
    public function importSelectedRows($file,$first_row,$last_row);
}