<?php
/**
 * Generate a PDF user manual with the exact supplied text.
 * Run: php scripts/generate_user_manual_pdf.php
 */

require __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;

$content = <<<'HTML'
<html>
<head>
  <meta charset="utf-8">
  <title>Loans Management System User Manual</title>
  <style>
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12pt; color: #111; }
    h1 { text-align:center; font-size:18pt; }
    h2 { font-size:14pt; margin-top:14px; }
    p { margin:6px 0; }
    li { margin:6px 0; }
    .section { margin-bottom:12px; }
    .muted { color:#666; font-size:10pt }
    pre { background:#f8fafc; padding:8px; border-radius:4px; }
  </style>
</head>
<body>
  <h1>R &amp; M Loans Management System User Manual</h1>

  <div class="section">
    <h2>1. Accessing the System 🔐</h2>
    <p>To begin, you must log in to the application.</p>
    <p><strong>Login Page</strong></p>
    <ul>
      <li>Enter your Email Address in the designated field.</li>
      <li>Enter your Password in the password field.</li>
      <li>(Optional) Check the Remember me box to keep your login session active.</li>
      <li>Click the Login button to access the main dashboard.</li>
    </ul>
  </div>

  <div class="section">
    <h2>2. Client Search and Navigation 🔎</h2>
    <p>The main screen allows you to search for clients and navigate their details.</p>
    <h3>Searching for a Client</h3>
    <ul>
      <li>Use the General Search box to find a client by name, client ID, or email.</li>
      <li>Alternatively, you can manually enter the Client #, Title, First Name, and Last Name in the input fields.</li>
      <li>Click the Search button.</li>
    </ul>
    <h3>Search Results</h3>
    <ul>
      <li>The Client Search Results panel on the left will display matching clients.</li>
      <li>Click a client's name (e.g., ADAMS, N (RM1029)) to load their full information into the main view.</li>
      <li>The client's information will be displayed across four main tabs: Client Detail, Loan Detail, Payment, and Reports.</li>
    </ul>
    <h3>Administration Tools (Admin Only) 👑</h3>
    <ul>
      <li>Administrators will see a Database button next to the "Welcome, Administrator" greeting. Normal users will not see this.</li>
      <li>Administrators can also see Delete buttons (e.g., Delete Loan and Delete on client details). Normal users will not see these.</li>
    </ul>
  </div>

  <div class="section">
    <h2>3. Client Detail Tab (Managing Client Information) 📝</h2>
    <p>This tab is used for viewing and updating the client’s personal, employment, and reference information.</p>
    <h3>Viewing Client Information</h3>
    <p>You can view details such as Title, Last Name, First Name, Phone 1, Phone 2, Address, and Email.</p>
    <h3>Managing Client Photos</h3>
    <p>To upload a client photo, click Choose File and then Upload Image (or Add Photo).</p>
    <h3>Employment Details</h3>
    <p>Enter or update the client’s Place of Employment, Employer’s Address, Work Telephone, and Exp. date of Work Permit. Note the status of the work permit (e.g., Expired).</p>
    <h3>Reference and Guarantor Details</h3>
    <p>Enter the full details for the client's Reference and Guarantor.</p>
    <h3>Updating/Saving Changes</h3>
    <ul>
      <li>After making any changes, click the Update button to save the information.</li>
      <li>Click New to clear the fields for a new client entry.</li>
      <li>Click Cancel to discard changes.</li>
      <li>Click Notepad to view or add notes related to the client.</li>
      <li>ADMIN ONLY: Click Delete to remove the client record.</li>
    </ul>
  </div>

  <div class="section">
    <h2>4. Loan Detail Tab (Managing Contracts) 💰</h2>
    <p>This tab displays all contracts associated with the selected client and allows for the creation of new loans.</p>
    <h3>Viewing Loan Contract Details</h3>
    <p>The active loan is displayed under Contract # (e.g., RM-000001).</p>
    <p>Key details include:</p>
    <ul>
      <li>Loan Amount (e.g., $600.00)</li>
      <li>Interest Rate (%) (e.g., 15)</li>
      <li>No. of Installments (e.g., 5)</li>
      <li>Installment Type (e.g., Weekly)</li>
      <li>Disbursement Date</li>
      <li>1st Payment Due on</li>
      <li>Installment Amount (e.g., $138.00)</li>
    </ul>
    <h3>Summary</h3>
    <p>The section at the bottom summarizes the total financial breakdown: Principal ($600.00), Interest ($90.00), and Total ($690.00).</p>
    <p>It also shows Total Penalty, Grand Total, and Amount Remaining.</p>
    <h3>Actions</h3>
    <ul>
      <li>Click Create Loan to start a new loan contract for the client.</li>
      <li>Click Print Contract to generate a copy of the loan agreement.</li>
      <li>ADMIN ONLY: Click Delete Loan to permanently remove the current contract.</li>
    </ul>
    <h3>Contract History</h3>
    <p>A table at the bottom displays a history of all contracts, showing their Status (e.g., CLOSED), Loan Amount, Interest, and Disbursement Date.</p>
  </div>

  <div class="section">
    <h2>5. Payment Tab (Recording Payments) 💳</h2>
    <p>This tab is used to process and record payments made by the client.</p>
    <h3>Making a New Payment</h3>
    <ul>
      <li>Enter the Payment Amount the client is submitting.</li>
      <li>The Payment Date defaults to today but can be changed using the calendar tool.</li>
      <li>Select the Payment Method from the dropdown (e.g., Cash).</li>
      <li>Add any necessary Notes about the payment.</li>
      <li>Click the Submit Payment button.</li>
    </ul>
    <h3>Payment Details</h3>
    <p>This section shows the Active Contract number and the Amount Remaining on the loan. You can also enter the Penalty Amount if applicable.</p>
    <h3>Payment Summary</h3>
    <p>This section updates with the Total Paid, current Balance, Total Penalty, and Grand Total after a payment is submitted.</p>
    <h3>History and Receipts</h3>
    <ul>
      <li>Click Print Latest Receipt to print a receipt for the last successful transaction.</li>
      <li>Click Payment History to view a detailed history of all transactions.</li>
      <li>The Transaction History table at the bottom will display the date, amount, method, notes, and a link to the receipt for every payment.</li>
    </ul>
  </div>

  <div class="section">
    <h2>6. Reports Tab 📊</h2>
    <p>(The screenshots did not detail the Reports tab, but this is where users would typically generate summaries, statements, and various administrative reports on client and loan performance.)</p>
    <p>Click the Reports tab to access available reporting tools.</p>
  </div>

  <div class="muted">Generated on: " . date('F d, Y H:i') . "</div>
</body>
</html>
HTML;

$dompdf = new Dompdf();
$dompdf->setPaper('A4', 'portrait');
$dompdf->loadHtml($content);
$dompdf->render();

$out = __DIR__ . '/../R_and_M_Loans_Management_System_User_Manual.pdf';
file_put_contents($out, $dompdf->output());

echo "PDF generated: $out\n";
