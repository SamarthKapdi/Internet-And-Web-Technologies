
let a = 10, b = 20;
console.log("Before swap (using third variable): a =", a, ", b =", b);

let temp = a;
a = b;
b = temp;

console.log("After swap (using third variable): a =", a, ", b =", b);



let x = 5, y = 15;
console.log("\nBefore swap (without third variable): x =", x, ", y =", y);

x = x + y;
y = x - y;
x = x - y;

console.log("After swap (without third variable): x =", x, ", y =", y);
