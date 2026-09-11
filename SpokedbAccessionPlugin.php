<?php
/**
 * SpokedbAccession
 * 
 * @copyright Copyright 2018 Eric C. Weig 
 * @license http://opensource.org/licenses/MIT MIT
 */

/**
 * The SpokedbAccession plugin.
 * 
 * @package Omeka\Plugins\spokedbAccession
 */
class SpokedbAccessionPlugin extends Omeka_Plugin_AbstractPlugin
{

    // Define Hooks

    protected $_hooks = array(
        'install',
        'uninstall',
        'admin_footer',
        'define_routes'
    );

    public function hookInstall()
    {

    }

    public function hookUninstall()
    {

    }

    function hookDefineRoutes($args)
    {
        $router = $args['router'];
    }

    # Ensure that interviews have an accession number.
    #
    # The interview must be assigned to a collection to get an accession number...
    // e.g., 2024oh_0608_arh0027  
    //          YYYY,  'oh',  total # acc#s for current year (zero-pad),        underscore,     project         increment count # of items in collection        
    //          2024,  'oh',  0608                                               '_'             'e.g., arh      0027
    public function hookAdminFooter() { 

        $items_edit_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

        // Only fire on items/edit... 
        if (strpos($items_edit_url, '/items/edit/') !== false) {

            $new_accession = "";
            $current_year = date('Y');
            $oh = "oh";
            
            $interview_accession = metadata('item', array('General', 'Interview Accession'));
            $collection = get_collection_for_item();

            // If collection exists, we can access the collection meta data to get the collection_id
            if ($collection) {
                $collection_id = metadata($collection, 'id');  // e.g. 58760 from om2_collection
                // ... and retrieve the total number of items in the collection... if needed...
                // $count_by_collection = metadata($collection, 'total items'); // e.g., 27 items in collection
            }
    
              // If there is a collection associated with this item, but NO accession number, then proceed...
              if ($interview_accession == NULL && $collection_id !== NULL) {
                
                $project_abbreviation = metadata($collection, array('Project', 'Project Code'));
                                
                // SQL
                // Note: In PHP's sprintf() function, the percent sign (%) is a special character used to define format specifiers. 
                //      To use an actual literal % character as a "wildcard" within the resulting string, you must escape it by using a double percent sign (%%). 

                $total_by_year_sql = "SELECT count(et.id) as year_total from om2_element_texts et WHERE et.element_id = '252' AND et.text LIKE '%d%%'";
                $count_total_by_year_query = sprintf($total_by_year_sql, $current_year);
                $count_by_collection_sql = "SELECT MAX(et.text) AS max_id FROM om2_items i JOIN om2_element_texts et ON i.id = et.record_id WHERE i.collection_id = '" . $collection_id . "' AND et.record_type = 'Item' AND et.element_id IN (252) ORDER BY et.text DESC";

                // SQL queries
                $db = get_db();
                $count_total_by_year_result = $db->fetchAll($count_total_by_year_query);
                
                $count_by_collection_query = $db->fetchAll($count_by_collection_sql);
                $count_by_collection_results = $count_by_collection_query[0]['max_id'];

                if ($count_by_collection_results) {
                    
                    // $counters = preg_match('(\d{1,5})"$', $count, $matches);
                    // $counters = 
                   
                    // preg_match('/(\d{1,5})"$)', $count_by_collection_results, $collection_match_array);
                    
                    // $pattern = '/(\d{1,5})"$/';
                    $pattern = '/\d{4}$/';
                    $result = preg_match($pattern, $count_by_collection_results, $matchez);
                    

                    if ($result === false) {
                        // An error occurred!
                        echo "Regex Error Code: " . preg_last_error();
                    } elseif ($result === 0) {
                        echo "No matches found.";
                    } else {
                        $count_by_collection = $matchez[0];
                        echo "Match found!";
                    }
                    
                    // preg_match('(\d+)(?:")$', $count_by_collection_results, $collection_match_array);
                               // /(\d+)(?:")$/
                    
                    // (\d+)(?:")$
                    $x = 0;
                }
                // \d{1,5}$
                // $res = preg_match('\d{1,5}$', $count_by_collection_query, $matches);



                // Default values... possibly modified via next statements...
                $count_by_year_next_padded = '0001';
                $count_by_collection_padded = '0001';

                if ($count_total_by_year_result[0]['year_total'] > 0 ) {
                    $count_by_year = $count_total_by_year_result[0]['year_total'];    
                    $count_by_year_next = intval($count_by_year) + 1;
                    $count_by_year_next_padded = str_pad($count_by_year_next, 4, "0", STR_PAD_LEFT);                
                }

                if ($count_by_collection > 0) {
                    $z = 0;        
                    $count_by_collection_padded = str_pad($count_by_collection, 4, 0, STR_PAD_LEFT);
                }

                // Build the accession
                $new_accession = $current_year . $oh . $count_by_year_next_padded . "_" . $project_abbreviation . $count_by_collection_padded;
?>
    <script>
        var myAccession = document.getElementById("Elements-252-0-text");
        if (myAccession && myAccession.value) {
            console.log("My input has a value!");
        } else {
            window.addEventListener('load', function () {
                document.getElementById("Elements-252-0-text").value = "<?php echo $new_accession; // HTML ?>";
            });

        }
    </script>

<?php
        } elseif (strpos($items_edit_url, '/items/edit/') == false) {
            // do nothing
        }

        }
    }
}
