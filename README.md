All runnable pages of php files must begin with<?php include_once('../classes/session.php');?>to load the session cookies.

On the Peri instance, new users can open `/start/registration_landing.php` from the lab IPv4 range `47.19.177.128/25`. The Peri registration form and its submit handler both check the client address reported by the web server. Successful registrations redirect to the login page. Elisa users sign in through Okta, which creates an account on the first authorized sign-in. Local registration is available only on Peri.

login_landing.php is directed by login.php to the start/start.php page where all the action is.

Before enabling Peri local login from this checkout, run `php scripts/install_peri_login_rate_limit.php` from the Peri application directory using a database account that can create the throttle table. The migration can be run again safely. The login handler limits failed attempts to 10 per account and 50 per IP in a rolling 15-minute window. A successful sign-in clears that account's failures. Elisa uses Okta sign-in.

classes_database.php uses classes/classes_app_settings.php to load app settings files stored outside the web root. The default appdata directory is /opt/straindatabase/appdata (Elisa). At Peri's physical web root /var/www/html/ku/kurshanlabdatabase.org, the app instead uses /home/ku/kurshanlabdatabase.org/appdata. Both contain app_settings.php, logging_files, and sequence_files. Only Elisa needs okta_settings.php; Peri uses local password login. See deployment-peri.md for setup.

The app settings file must return an array with these keys:

```
<?php

return [
    'db_name' => 'straindatabase',
    'db_user' => 'root',
    'db_pass' => '',
    'instance_key' => 'elisa',
];
```

The instance_key controls generated lab-produced names. For instance_key elisa, alleles and transgenes use the grz prefix and strains use UPS. For instance_key peri, alleles and transgenes use kur and strains use PTK. The same setting is also used by the edit/submit pages to decide whether an existing allele, transgene, or strain is lab-produced.

Notice that the reference to the database is a static class variable, and the option PDO::ATTR_PERSISTENT is passed to PDO to ensure we keep the same database connection for the entire time the user is logged in.

Also, most of the database program utilizes object-oriented code. There are three main classes, the GeneticElement set of classes, the LoadGeneticElement set of classes and the Search classes.
The LoadGeneticElement classes serve mainly to load elements of a mysql table into a select structure, which is managed by the third-party selectize.js.
The GeneticElement classes do the heavy work of manipulating the database. Of note, all entries that manipulate multiple tables (whenever there is a one to many mapping relationship, linking tables are used, for example, to reference items like alleles and transgenes belonging to strains fluoro/tags to plasmids) use transactions to ensure the operations are atomic. (For the freezer/nitrogen locations, these columns are unique in the database. You can see all these relationships by dumping the database).
Another thing is for the editing entities, the program is careful to compare the original to the edited version (even across subentries like the alleles and transgenes of a strain) and only update if there was a change. This is done because we want edited entries to save the identity of the most recent edit. When a change occurs anywhere in the entity, the entire entity is resaved. This requires deleting all the existing entries (including alleles and transgenes for strains, for example) and resaving the new (whether or not they are new) ones.

The edit pages serve a dual role for entering new data and editing existing entries. For editing, they retrieve the info from selected list item (from the listed selected by the radio button in the edit entries screen) and populate the appropriate edit fields. Each edit page checks each entry if it's being edited or not to know whether to display an empty entry or filled in from the retrieved info. When saving we pass both the initial info and any edited values so that we can determine if the user made any changes. Only if there were changes do we resave everything.

The Search classes serve to handle searches. There is a separate set of joiner classes to handle joins.
Part of the search builds the columns, thesearchstring, and the from clause. Then the joiner classes is used to build up the various different joins.
The different fields of the search are ANDed with each other with the exception of the comment search. That search is UNIONed with the rest of the search. Comment search can also be limited to just strains for the strains search or it can include (ORed) the comments of genes and transgenes associated with the strain.The buildquery array contains the values where there are question mark placeholders in the rest of the search string. Everything must be in the same order. This is how PDO works.Among fields with multiple entries, by default the search is currently ORed. When there is more than one element, the checkbox undims and it can be unhchecked. This makes the search for that field an AND search. Doing an AND search is more complex. It requires searching "in" for the elements (transgene.transgene.id in (elements go here)), group by and an having clause with the count of distinct items.

The table classes outputting the search serve a dual role now. They also setup for saving all the results to a csv file.

There is one other major class, Logger. The logger class is responsible for logging every action taken to the database, both new entries and editing of existing entries. The way logging works is that it is a randomly-named file stored in the folder /opt/straindatabase/appdata/logging_files. The file is created per-user per-session and records the actions just described. It's 36-character filename that is shuffled based on all the digits and lowercase letters. Very unlikely we will hit a conflict. However, over time the filenames will build up. We will eventually have a script that runs once a month or so to cleanup the files that are over 30 days old. So this way, this won't build up forever.We could store all this in the database and have a PHP script do the deleting.
