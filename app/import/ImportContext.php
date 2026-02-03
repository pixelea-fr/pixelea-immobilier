<?php 
class ImportContext {
    private $importStrategy;

    public function setImportStrategy(ImportStrategy $strategy) {
        $this->importStrategy = $strategy;
    }

    public function importFile($file) {
        $this->importStrategy->import($file);
    }

    public function importFileSelectedRows($file,$first_row,$last_row) {
        $this->importStrategy->importSelectedRows($file,$first_row,$last_row);
    }
}
