@qtype @qtype_accounting
Feature: Attempt Buchungssatz questions
  As a student
  I need to answer accounting entry questions
  So that I can demonstrate my bookkeeping knowledge

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email               |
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
  Scenario: JavaScript number helpers preserve locale and monetary precision
    Given the following accounting questions exist:
      | questioncategory | name            | questiontext         |
      | Test questions   | Number helpers  | Check number inputs. |
    And I am on the "Number helpers" "core_question > preview" page logged in as "teacher1"
    Then the accounting number helpers pass their regression checks

  @javascript
  Scenario: JavaScript entry deletion hides rows and reuses their indices in card view
    Given the following accounting questions exist:
      | questioncategory | name           | questiontext       | allowmultipleentries |
      | Test questions   | Entry controls | Add entry amounts. | 1                    |
    And I am on the "Entry controls" "core_question > preview" page logged in as "teacher1"
    And I view the accounting question in a "wide" window
    When I click on "Add Debit Entry" "button"
    And I click on "Add Credit Entry" "button"
    And I click on ".qtype_accounting-entry-row[data-entry='1'] .qtype_accounting-delete-debit" "css_element"
    And I click on ".qtype_accounting-entry-row[data-entry='1'] .qtype_accounting-delete-credit" "css_element"
    Then ".qtype_accounting-entry-row[data-entry='1']" "css_element" should not be visible
    And ".qtype_accounting-entry-row[data-entry='0'] .qtype_accounting-delete-debit" "css_element" should not be visible
    And ".qtype_accounting-entry-row[data-entry='0'] .qtype_accounting-delete-credit" "css_element" should not be visible
    When I view the accounting question in a "narrow" window
    Then ".qtype_accounting-mobile-card[data-entry='1']" "css_element" should not exist
    When I click on "Add Debit Entry" "button" in the ".qtype_accounting-mobile-view" "css_element"
    Then ".qtype_accounting-mobile-card[data-entry='1'][data-side='debit']" "css_element" should be visible
    And ".qtype_accounting-entry-row[data-entry='1'].qtype_accounting-deleted-row" "css_element" should not exist
    When I view the accounting question in a "wide" window
    Then ".qtype_accounting-entry-row[data-entry='1']" "css_element" should be visible

  @javascript
  Scenario: JavaScript card fields retain selections when switching layouts
    Given the following accounting questions exist:
      | questioncategory | name          | questiontext           |
      | Test questions   | Card controls | Keep selected amounts. |
    And I am on the "Card controls" "core_question > preview" page logged in as "teacher1"
    When I view the accounting question in a "narrow" window
    And I set the field with xpath "//div[contains(@class,'qtype_accounting-mobile-card')][@data-side='debit']//select" to "1200"
    And I set the field with xpath "//div[contains(@class,'qtype_accounting-mobile-card')][@data-side='debit']//input" to "100"
    And I set the field with xpath "//div[contains(@class,'qtype_accounting-mobile-card')][@data-side='credit']//select" to "8400"
    And I set the field with xpath "//div[contains(@class,'qtype_accounting-mobile-card')][@data-side='credit']//input" to "100"
    And I click on ".qtype_accounting-mobile-section[data-section='debit'] h4" "css_element"
    And I view the accounting question in a "wide" window
    Then the accounting response has debit "1200" amount "100,00" and credit "8400" amount "100,00"
    When I view the accounting question in a "narrow" window
    Then ".qtype_accounting-mobile-card[data-side='debit']" "css_element" should be visible
    And ".qtype_accounting-mobile-card[data-side='credit']" "css_element" should be visible

  @javascript
  Scenario: Student can see Buchungssatz question in preview
    Given the following accounting questions exist:
      | questioncategory | qtype        | name            | questiontext                                   |
      | Test questions   | accounting | Simple Question | A customer pays 1000 EUR in cash for services. |
    And I am on the "Simple Question" "core_question > preview" page logged in as "teacher1"
    Then I should see "A customer pays 1000 EUR in cash for services."
    And I should see "Debit"
    And I should see "Credit"

  @javascript
  Scenario: Question displays correctly in quiz
    Given the following accounting questions exist:
      | questioncategory | qtype        | name            | questiontext                                   |
      | Test questions   | accounting | Quiz Question   | Record this transaction: Cash sale of 500 EUR. |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 1 | C1     | quiz1    |
    And quiz "Quiz 1" contains the following questions:
      | question      | page |
      | Quiz Question | 1    |
    And I am on the "Quiz 1" "mod_quiz > View" page logged in as "student1"
    When I press "Attempt quiz"
    Then I should see "Record this transaction: Cash sale of 500 EUR."
    And I should see "Debit"
    And I should see "Credit"

  @javascript
  Scenario: Student can add additional entry rows
    Given the following accounting questions exist:
      | questioncategory | qtype        | name            | questiontext                  |
      | Test questions   | accounting | Multi Question  | Record multiple transactions. |
    And I am on the "Multi Question" "core_question > preview" page logged in as "teacher1"
    Then I should see "Add Debit Entry"
    When I click on "Add Debit Entry" "button"
    Then ".qtype_accounting-entry-row" "css_element" should exist

  @javascript
  Scenario: Question shows Per and an labels
    Given the following accounting questions exist:
      | questioncategory | qtype        | name            | questiontext        |
      | Test questions   | accounting | Label Question  | Test Per/an labels. |
    And I am on the "Label Question" "core_question > preview" page logged in as "teacher1"
    Then I should see "Dr."
    And I should see "Cr."

  @javascript
  Scenario: Preview fill in correct response works
    Given the following accounting questions exist:
      | questioncategory | qtype        | name            | questiontext                | debitaccount | debitamount | creditaccount | creditamount |
      | Test questions   | accounting | Fill Question   | Test fill correct response. | 1200      | 1000       | 8400       | 1000        |
    And I am on the "Fill Question" "core_question > preview" page logged in as "teacher1"
    When I press "Fill in correct responses"
    Then the accounting response has debit "1200" amount "1.000,00" and credit "8400" amount "1.000,00"

  @javascript
  Scenario: Student can complete a quiz attempt
    Given the following accounting questions exist:
      | questioncategory | qtype        | name            | questiontext   | debitaccount | debitamount | creditaccount | creditamount |
      | Test questions   | accounting | Complete Quiz   | Complete test. | 1200      | 100        | 8400       | 100         |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 1 | C1     | quiz1    |
    And quiz "Quiz 1" contains the following questions:
      | question      | page |
      | Complete Quiz | 1    |
    When I am on the "Quiz 1" "mod_quiz > View" page logged in as "student1"
    And I press "Attempt quiz"
    # Fill in the account fields using CSS selectors
    And I set the field with xpath "//select[contains(@name,'debitaccount_0')]" to "1200"
    And I set the field with xpath "//input[contains(@name,'debitamount_0')]" to "100"
    And I set the field with xpath "//select[contains(@name,'creditaccount_0')]" to "8400"
    And I set the field with xpath "//input[contains(@name,'creditamount_0')]" to "100"
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    Then I should see "Finished"
