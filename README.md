# EXT:faq

Frequently asked questions as content elements, with questions, question categories and a question form.

Supports TYPO3 13.4 and 14.3.

## Plugins

| Plugin | Shows |
|---|---|
| FAQ | A list of questions. The source of the questions is configurable (see below). |
| FAQ All Categories | All categories with their questions, followed by the questions without a category. |
| FAQ Single Category Selection | The questions of one category. |
| FAQ Question Input | A form for visitors to send in a question. |

## Entering questions

### Inside the plugin

Open the FAQ plugin and use the tab **Questions** to add question and answer pairs, sort them by drag and drop, and hide
them one by one. The questions are stored on the page of the plugin and belong to the plugin: copying, moving or
deleting the plugin copies, moves or deletes its questions.

Set **Question source** in the plugin settings to *Questions entered in this plugin* to show them.

### As separate records

Questions and categories are records of their own. They can be created on a normal page or in a folder, a category
is optional.

## Question source and page scope

The FAQ plugin offers these sources:

* *Questions of the categories*: the questions of the selected initial category (the default, and the former behaviour)
* *All questions*
* *Questions without a category*
* *Questions entered in this plugin*

With **Only questions from this page** the list shows just the questions stored on the page of the plugin. Without it,
questions from all pages are listed.

## Categories and languages

* In *Questions of the categories* mode, choose one or several **Categories** in the plugin. The plugin then shows the
  questions of exactly these categories. Without a choice, the initial category and its sub categories are used.
* Questions and categories can be translated. Translated questions stay assigned to the categories of the default
  language, and the title of a category is shown translated. In a language without translation the default language
  record is shown if the site language falls back to it (mixed mode).

## Categories of the questions of a plugin

Other plugins (FAQ All Categories, Single Category and the category mode of the FAQ plugin) find the questions that
are entered in a plugin through a category:

* Choose a category in the field **Category of these questions** of the tab *Questions*, or create a new one with the
  plus button next to the field.
* Without a choice, a category named like the page of the plugin is used. It is created when the first question is saved,
  follows the title of the page and is deleted when no question uses it anymore.
* Two plugins on one page must not both use the page category, otherwise their questions are merged. An editor gets a
  warning when this happens. Choose a category for at least one of them.

Hiding a plugin does not hide its questions in other plugins that list their category.

## Caching

The list plugins are cacheable. The pages are tagged with the question and category tables, so adding or changing a
record flushes them. Only the submit action of the question form is not cached.

## Extension configuration

| Setting | |
|---|---|
| `enableManuallySorting` | Questions and categories are sorted manually in the backend. Run the database compare after changing it. |
| `defaultFormSenderEmail`, `defaultFormSenderName`, `fallbackFormReceivingEmail`, `fallbackFormReceivingName` | Sender and receiver of the question form. |

## Development

```
composer install
composer code                 # php-cs-fixer
composer test:functional      # needs no database service, SQLite is the default
```

Use `typo3DatabaseDriver=mysqli typo3DatabaseHost=... composer test:functional` to run the functional tests on MySQL
or MariaDB.
