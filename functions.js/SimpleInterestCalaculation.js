// Simple Interest = (Principal * Rate * Time) / 100

function calculateSimpleInterest(principal, rate, time) {
    let simpleInterest = (principal * rate * time) / 100;
    return simpleInterest;
}

// Example usage:
let principal = 1000; // amount in currency
let rate = 5;         // annual interest rate in %
let time = 2;         // time in years

let interest = calculateSimpleInterest(principal, rate, time);

console.log("Simple Interest: " + interest);
