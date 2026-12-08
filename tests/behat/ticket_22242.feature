@qtype @qtype_accounting @ticket22242
Feature: Accounting code review regressions
  Accounting questions keep their own number formats and provide accessible editing with or without JavaScript.

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
      | student1 | Student   | One      | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |

  @javascript
  Scenario: German and US questions keep independent formats on the same quiz page
    Given the following accounting questions exist:
      | questioncategory | name            | questiontext       | numberformat |
      | Test questions   | German question | German transaction | de           |
      | Test questions   | US question     | US transaction     | us           |
    And the following "activities" exist:
      | activity | name       | course | idnumber |
      | quiz     | Mixed quiz | C1     | quiz1    |
    And quiz "Mixed quiz" contains the following questions:
      | question        | page |
      | German question | 1    |
      | US question     | 1    |
    And I am on the "Mixed quiz" "mod_quiz > View" page logged in as "student1"
    When I press "Attempt quiz"
    And I view the accounting question in a "wide" window
    And I set the field with xpath "//div[@data-numberformat='de']//input[contains(@name,'debitamount_0')]" to "1234,56"
    And I set the field with xpath "//div[@data-numberformat='us']//input[contains(@name,'debitamount_0')]" to "1234.56"
    And I click on "German transaction" "text"
    Then the field with xpath "//div[@data-numberformat='de']//input[contains(@name,'debitamount_0')]" matches value "1.234,56"
    And the field with xpath "//div[@data-numberformat='us']//input[contains(@name,'debitamount_0')]" matches value "1,234.56"
    When I view the accounting question in a "narrow" window
    And I set the field with xpath "//div[@data-numberformat='de']//div[@data-side='debit']//input" to "2345,67"
    And I set the field with xpath "//div[@data-numberformat='us']//div[@data-side='debit']//input" to "2345.67"
    And I click on "German transaction" "text"
    Then the field with xpath "//div[@data-numberformat='de']//div[@data-side='debit']//input" matches value "2.345,67"
    And the field with xpath "//div[@data-numberformat='us']//div[@data-side='debit']//input" matches value "2,345.67"
    When I view the accounting question in a "wide" window
    Then the field with xpath "//div[@data-numberformat='de']//input[contains(@name,'debitamount_0')]" matches value "2.345,67"
    And the field with xpath "//div[@data-numberformat='us']//input[contains(@name,'debitamount_0')]" matches value "2,345.67"

  Scenario Outline: Create and reopen a correct answer without JavaScript
    Given I am on the "Course 1" "core_question > course question bank" page logged in as "teacher1"
    When I press "Create a new question ..."
    And I set the field "Accounting Entry" to "1"
    And I press "Add"
    And I set the field "Question name" to "No JavaScript answer"
    And I set the field "Question text" to "Record the transaction."
    And I set the field "Number format" to "<format>"
    And I set the field "Accounts of this question" to multiline:
      """
      Bank
      Cash
      """
    And I press "Add Entry"
    And I set the field "debitaccount[0]" to "Bank"
    And I set the field "creditaccount[0]" to "Cash"
    And I set the field "debitamount[0]" to "<amount>"
    And I set the field "creditamount[0]" to "<amount>"
    And I set the field "weight_debitaccount[0]" to "3"
    And I press "id_submitbutton"
    Then I should see "No JavaScript answer"
    When I am on the "No JavaScript answer" "core_question > edit" page
    Then the field "debitaccount[0]" matches value "Bank"
    And the field "creditaccount[0]" matches value "Cash"
    And the field "debitamount[0]" matches value "<amount>"
    And the field "creditamount[0]" matches value "<amount>"
    And the field "weight_debitaccount[0]" matches value "3"

    Examples:
      | format   | amount |
      | #.###,00 | 12,50  |
      | #,###.00 | 12.50  |

  @javascript @accessibility
  Scenario Outline: Student controls meet accessibility standards in each layout
    Given the following accounting questions exist:
      | questioncategory | name           | questiontext             |
      | Test questions   | Accessibility  | Record this transaction. |
    And I am on the "Accessibility" "core_question > preview" page logged in as "teacher1"
    When I view the accounting question in a "<layout>" window
    Then the ".qtype_accounting-question-container" "css_element" should meet accessibility standards

    Examples:
      | layout |
      | wide   |
      | narrow |

  @javascript @accessibility
  Scenario: Editor fields retain accessible names and keyboard navigation after enhancement
    Given I am on the "Course 1" "core_question > course question bank" page logged in as "teacher1"
    When I press "Create a new question ..."
    And I set the field "Accounting Entry" to "1"
    And I click on "Add" "button" in the "Choose a question type to add" "dialogue"
    And I set the field "Accounts of this question" to multiline:
      """
      Bank
      Cash
      """
    Then the accounting editor controls have accessible names
    When I set the field "debitaccount[0]" to "Bank"
    And I set the focus on the "debitaccount[0]" "field"
    And I press the tab key
    Then the focused accounting field is "debitamount[0]"
    When I set the field "creditaccount[0]" to "Cash"
    And I set the focus on the "creditaccount[0]" "field"
    And I press the tab key
    Then the focused accounting field is "creditamount[0]"
    And the accounting editor controls have accessible names
    And the ".qtype_accounting-editor-table" "css_element" should meet accessibility standards
