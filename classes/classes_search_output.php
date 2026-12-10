<?php

  class TableOutputClass {
    protected $fileData;
      public function __construct() {
        $this->fileData = "";
      }

    public function appendColumn () {
      $this->fileData = $this->fileData . "\t";
    }

    public function appendTableRow () {
      echo "</tr>";
      $this->fileData = $this->fileData . "\n";
    }

    public function appendTableRowStartWithClass ($inClass_param) {
      echo "<tr class=$inClass_param>"; // there is no closing tag here; this means we are at the start of a row only
      // we just started a row; the row is not done yet!
    }

    public function appendTableHeader ($stringToAppend_param) {
      echo "<th>$stringToAppend_param</th>";
      $this->fileData = $this->fileData . $stringToAppend_param;
      $this->appendColumn();
    }

    public function appendTableData ($stringToAppend_param) {

       // BUGFixed 2025-05-20 remove spurious returns and newline
      $stringToAppend_param = str_replace([chr(13), chr(10)],'', $stringToAppend_param);

      // BUGFixed 2025-05-20 for some reason some cells are drawing too wide
      echo "<td class='wrap'>$stringToAppend_param</td>";
      $this->fileData = $this->fileData . $stringToAppend_param;
      $this->appendColumn();
    }

    // this method skips add table data tags
    public function appendExportedTableData ($stringToAppend_param) {
      $this->fileData = $this->fileData . $stringToAppend_param;
      $this->appendColumn();
    }

    public function appendTableDataWithClass ($stringToAppend_param, $inClass_param) {
      echo "<td class=$inClass_param>$stringToAppend_param</td>";
      $this->fileData = $this->fileData . $stringToAppend_param;
      $this->appendColumn();
    }

     public function appendTableDataWithClassAndID ($stringToAppend_param, $inClass_param, $inID_param) {
      echo "<td id=$inID_param class=$inClass_param>$stringToAppend_param</td>";
      $this->fileData = $this->fileData . $stringToAppend_param;
      $this->appendColumn();
    }

    //actual saving is done in javascript via hidden buttons to transfer the data
    public function returnTheFileData () {
      return $this->fileData;
    }
  }

  class PrintOutputClass {
    // These are ordered as they appeared in the old positional payload.
    // True indicates a value reused from an HTML search-result cell.
    private const RESULT_FIELDS = [
      'strain name' => true,
      'genotype' => true,
      'isolation name' => true,
      'strain comments' => true,
      'genotype comments' => true,
      'transgene info' => true,
      'parent strains' => true,
      'contributor' => true,
      'freezer location' => false,
      'nitrogen location' => false,
      'allele sequence file' => true,
      'handed off date' => true,
      'frozen on' => true,
      'survived on' => true,
      'moved to final dest on' => true,
      'thawed on' => true,
      'high value reason' => false,
      'authored by' => false,
      'edited by' => false,
    ];

    private array $fields = [];

    private static function plainText(string $field, string $value): string {
      if (self::RESULT_FIELDS[$field] ?? false) {
        return html_entity_decode(str_replace('<br>', "\n", $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
      }
      return $value;
    }

    public function appendToPrintData(string $field, $value): void {
      $this->fields[$field] = self::plainText($field, (string)$value);
    }

    public static function decodeFields($payload): array {
      $labels = ['strain id', ...array_keys(self::RESULT_FIELDS)];
      $fields = array_fill_keys($labels, '');
      if (!is_string($payload)) {
        return $fields;
      }

      if (str_starts_with($payload, '¶')) {
        $values = explode('¶', substr($payload, strlen('¶')));
        foreach (array_keys(self::RESULT_FIELDS) as $index => $field) {
          $fields[$field] = self::plainText($field, $values[$index] ?? '');
        }
        return $fields;
      }

      $values = json_decode($payload, true);
      foreach ($labels as $field) {
        if (is_string($values[$field] ?? null)) {
          $fields[$field] = $values[$field];
        }
      }
      return $fields;
    }

    public function assignToStrainName ($inID_param, $inLinkText_param = NULL) {
      $fileDataEncoded = rawurlencode(json_encode($this->fields, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
      $linkText = $inLinkText_param ?? $inID_param;
      $linkHtml = '<a href="print_strain.php?output=' . $fileDataEncoded . '" target="_blank" rel="noopener noreferrer">' . $linkText . '</a>';

      echo '<script type="text/javascript">
        document.addEventListener("DOMContentLoaded", function() {
          document.getElementById(' . json_encode($inID_param, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) . ').innerHTML = ' . json_encode($linkHtml, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) . ';
        });
      </script>';


    }
  }
?>
