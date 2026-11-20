import os
import copy
from fpdf import FPDF
from fpdf.enums import XPos, YPos

nodes = ['A', 'B', 'C', 'D', 'E', 'F', 'G']
edges = {
    ('A', 'B'): 10, ('A', 'C'): 9, ('B', 'C'): 12, ('B', 'D'): 1,
    ('B', 'E'): 2, ('C', 'D'): 16, ('C', 'F'): 9, ('D', 'E'): 6,
    ('D', 'F'): 1, ('E', 'F'): 17, ('E', 'G'): 14, ('F', 'G'): 19
}

cost = {}
for u in nodes:
    for v in nodes:
        if u == v: cost[(u, v)] = 0
        elif (u, v) in edges: cost[(u, v)] = edges[(u, v)]
        elif (v, u) in edges: cost[(u, v)] = edges[(v, u)]
        else: cost[(u, v)] = float('inf')

neighbors = {u: sorted([v for v in nodes if u != v and cost[(u, v)] < float('inf')]) for u in nodes}

class DVRPDF(FPDF):
    def __init__(self):
        super().__init__(orientation='P', unit='mm', format='A4')
        self.set_auto_page_break(auto=True, margin=12)
        self.set_margins(12, 12, 12)

    def header(self):
        if self.page_no() > 1:
            self.set_font('helvetica', 'B', 8)
            self.set_text_color(30, 58, 138)
            self.cell(110, 4.5, 'BAUST | Department of CSE | CSE 3205: Computer Networks', align='L')
            self.set_font('helvetica', 'I', 8)
            self.set_text_color(100, 110, 120)
            self.cell(76, 4.5, 'Distance Vector Routing Algorithm -- Assignment', align='R', new_x=XPos.LMARGIN, new_y=YPos.NEXT)
            self.set_draw_color(30, 58, 138)
            self.set_line_width(0.4)
            self.line(12, 17, 198, 17)
            self.ln(3)

    def footer(self):
        self.set_y(-10)
        self.set_font('helvetica', 'I', 8)
        self.set_text_color(120, 130, 140)
        self.set_draw_color(210, 220, 230)
        self.line(12, 287, 198, 287)
        self.cell(0, 6, f'Student ID: 0802410205101081  |  Page {self.page_no()} of {{nb}}', align='C')

    def add_top_banner(self):
        self.set_fill_color(241, 245, 249)
        self.set_draw_color(30, 58, 138)
        self.set_line_width(0.7)
        self.rect(12, 12, 186, 32, style='FD')
        
        self.set_y(14)
        self.set_font('helvetica', 'B', 11.5)
        self.set_text_color(15, 23, 42)
        self.cell(0, 4.5, 'Bangladesh Army University of Science and Technology (BAUST), Saidpur', align='C', new_x=XPos.LMARGIN, new_y=YPos.NEXT)
        
        self.set_font('helvetica', 'B', 9.5)
        self.set_text_color(51, 65, 85)
        self.cell(0, 4.2, 'Department of Computer Science and Engineering (CSE)', align='C', new_x=XPos.LMARGIN, new_y=YPos.NEXT)
        
        self.set_font('helvetica', 'B', 10)
        self.set_text_color(180, 20, 30)
        self.cell(0, 4.5, 'CSE 3205: Computer Networks -- Distance Vector Routing Assignment', align='C', new_x=XPos.LMARGIN, new_y=YPos.NEXT)
        
        # Student Info bar
        self.set_y(46)
        self.set_fill_color(255, 255, 255)
        self.set_draw_color(203, 213, 225)
        self.set_line_width(0.3)
        self.rect(12, 46, 186, 8, style='FD')
        self.set_xy(14, 47.5)
        self.set_font('helvetica', 'B', 8.5)
        self.set_text_color(30, 41, 59)
        self.cell(62, 5, 'Student ID: 0802410205101081')
        self.cell(62, 5, 'Course: CSE 3205 (Computer Networks)')
        self.cell(62, 5, 'Level / Term: Level 3 Term II')
        self.set_y(56)

    def draw_network_diagram(self, start_y):
        self.set_draw_color(100, 116, 139)
        self.set_line_width(0.6)
        
        coords = {
            'A': (30, start_y + 22),
            'B': (62, start_y + 6),
            'C': (62, start_y + 38),
            'D': (98, start_y + 22),
            'E': (134, start_y + 6),
            'F': (134, start_y + 38),
            'G': (170, start_y + 22)
        }
        
        edge_list = [
            ('A', 'B', '10', -4, -4),
            ('A', 'C', '9', -4, 4),
            ('B', 'C', '12', 3, 0),
            ('B', 'D', '1', -3, -2),
            ('B', 'E', '2', 0, -3),
            ('C', 'D', '16', -3, 2),
            ('C', 'F', '9', 0, 3),
            ('D', 'E', '6', -2, -2),
            ('D', 'F', '1', -2, 2),
            ('E', 'F', '17', 3, 0),
            ('E', 'G', '14', 3, -3),
            ('F', 'G', '19', 3, 3)
        ]
        
        for u, v, w, ox, oy in edge_list:
            x1, y1 = coords[u]
            x2, y2 = coords[v]
            self.set_draw_color(148, 163, 184)
            self.line(x1, y1, x2, y2)
            
            mx = (x1 + x2) / 2 + ox
            my = (y1 + y2) / 2 + oy
            self.set_font('helvetica', 'B', 7.5)
            self.set_text_color(180, 20, 30)
            self.text(mx - 1.5, my + 1, w)
            
        r = 5.2
        for name, (x, y) in coords.items():
            if name == 'A':
                self.set_fill_color(254, 202, 202)
                self.set_draw_color(220, 38, 38)
            else:
                self.set_fill_color(186, 230, 253)
                self.set_draw_color(2, 132, 199)
            self.set_line_width(0.7)
            self.circle(x, y, r, style='FD')
            
            self.set_font('helvetica', 'B', 9)
            self.set_text_color(15, 23, 42)
            self.text(x - 1.6, y + 1.6, name)
            
        self.set_y(start_y + 47)

    def section_title(self, text):
        self.set_font('helvetica', 'B', 9.5)
        self.set_text_color(255, 255, 255)
        self.set_fill_color(30, 58, 138)
        self.cell(186, 6, f'  {text}', fill=True, new_x=XPos.LMARGIN, new_y=YPos.NEXT)
        self.ln(1.5)

    def print_iteration_matrix(self, it_num, table_data, changed_cells=set()):
        self.set_fill_color(30, 58, 138)
        self.set_text_color(255, 255, 255)
        self.set_font('helvetica', 'B', 8.2)
        
        self.cell(18, 5.2, 'Dest', border=1, fill=True, align='C')
        for node in nodes:
            self.cell(24, 5.2, f'Router {node}', border=1, fill=True, align='C')
        self.ln()
        
        for dest in nodes:
            self.set_font('helvetica', 'B', 8)
            self.set_fill_color(241, 245, 249)
            self.set_text_color(15, 23, 42)
            self.cell(18, 4.6, dest, border=1, fill=True, align='C')
            
            for u in nodes:
                c, nh = table_data[u][dest]
                cost_str = str(c) if c != float('inf') else 'inf'
                val_str = f'{cost_str} ({nh})'
                
                if (u, dest) in changed_cells:
                    self.set_fill_color(254, 240, 138)
                    self.set_text_color(180, 20, 30)
                    self.set_font('helvetica', 'B', 7.8)
                else:
                    if u == dest:
                        self.set_fill_color(248, 250, 252)
                        self.set_text_color(100, 116, 139)
                    else:
                        self.set_fill_color(255, 255, 255)
                        self.set_text_color(30, 41, 59)
                    self.set_font('helvetica', '', 7.6)
                    
                self.cell(24, 4.6, val_str, border=1, fill=True, align='C')
            self.ln()
        self.ln(1.5)

    def print_note(self, text):
        self.set_font('helvetica', 'I', 7.8)
        self.set_text_color(71, 85, 105)
        self.multi_cell(186, 3.8, text, new_x=XPos.LMARGIN, new_y=YPos.NEXT)
        self.ln(1)

    def print_calc_box(self, calcs):
        self.set_fill_color(248, 250, 252)
        self.set_draw_color(203, 213, 225)
        self.set_line_width(0.3)
        self.rect(12, self.get_y(), 186, len(calcs)*4.0 + 3, style='FD')
        self.set_xy(14, self.get_y() + 1.5)
        self.set_font('courier', 'B', 7.4)
        self.set_text_color(30, 41, 59)
        for line in calcs:
            self.cell(0, 4.0, line, new_x=XPos.LMARGIN, new_y=YPos.NEXT)
            self.set_x(14)
        self.ln(2.5)

def generate_assignment_pdf(output_path):
    pdf = DVRPDF()
    pdf.alias_nb_pages()
    
    # ---------------- PAGE 1 ----------------
    pdf.add_page()
    pdf.add_top_banner()
    
    pdf.section_title('1. Network Topology & Assigned Link Distances')
    pdf.print_note("Network topology with 7 nodes (A to G) and 12 bidirectional links. Link distances are assigned for Student ID 0802410205101081 from the official allocation spreadsheet.")
    
    # Diagram
    curr_y = pdf.get_y()
    pdf.draw_network_diagram(curr_y)
    
    # Given Link Distances Table
    pdf.set_fill_color(241, 245, 249)
    self_y = pdf.get_y()
    pdf.set_font('helvetica', 'B', 8)
    pdf.set_text_color(15, 23, 42)
    pdf.cell(186, 4.8, 'Assigned Link Distances for ID: 0802410205101081', border=1, fill=True, align='C', new_x=XPos.LMARGIN, new_y=YPos.NEXT)
    
    link_row1 = [('A-B', 10), ('A-C', 9), ('B-C', 12), ('B-D', 1), ('B-E', 2), ('C-D', 16)]
    link_row2 = [('C-F', 9), ('D-E', 6), ('D-F', 1), ('E-F', 17), ('E-G', 14), ('F-G', 19)]
    
    pdf.set_font('helvetica', '', 7.8)
    for row in [link_row1, link_row2]:
        for name, val in row:
            pdf.set_font('helvetica', 'B', 7.8)
            pdf.set_text_color(71, 85, 105)
            pdf.cell(15, 4.5, name, border=1, align='C')
            pdf.set_font('helvetica', 'B', 8)
            pdf.set_text_color(180, 20, 30)
            pdf.cell(16, 4.5, str(val), border=1, align='C')
        pdf.ln()
    pdf.ln(2)
    
    pdf.section_title('2. Distance Vector Routing Principle & Bellman-Ford Equation')
    pdf.print_note(
        "Each router x maintains a distance vector Dx = [Dx(y) : y in V]. Routers periodically share their vectors with direct neighbors.\n"
        "Upon receiving vectors from neighbor v, router x updates its distance to destination y using the Bellman-Ford equation:\n"
        "      Dx(y) = min_v { c(x, v) + Dv(y) }          NextHop_x(y) = argmin_v { c(x, v) + Dv(y) }\n"
        "Format of entries in routing tables below: Cost (Next Hop). For example, 11 (B) means cost 11 via next hop router B."
    )
    
    pdf.section_title('3. Iteration 0 -- Initial State (Local Knowledge Only)')
    pdf.print_note("Initially, each router knows only the direct link costs to its immediate neighbors. All other destinations have cost inf (-).")
    
    # Iteration 0 table
    t0 = {u: {v: (0, u) if u == v else ((cost[(u, v)], v) if cost[(u, v)] < float('inf') else (float('inf'), '-')) for v in nodes} for u in nodes}
    pdf.print_iteration_matrix(0, t0)

    # ---------------- PAGE 2 ----------------
    pdf.add_page()
    pdf.section_title('4. Iteration 1 -- First Vector Exchange with Immediate Neighbors')
    pdf.print_note(
        "Routers exchange their initial distance vectors with neighbors. Each router updates its table using Bellman-Ford logic.\n"
        "Yellow highlighted cells indicate newly discovered routes or improved costs (22 entries updated across all routers)."
    )
    
    # Iteration 1 simulation
    t1 = copy.deepcopy(t0)
    changed_it1 = set()
    for u in nodes:
        for dest in nodes:
            if u == dest: continue
            min_c = t0[u][dest][0]
            best_hop = t0[u][dest][1]
            for v in neighbors[u]:
                cv = cost[(u, v)] + t0[v][dest][0]
                if cv < min_c:
                    min_c = cv
                    best_hop = v
            if min_c != t0[u][dest][0] or best_hop != t0[u][dest][1]:
                t1[u][dest] = (min_c, best_hop)
                changed_it1.add((u, dest))
                
    pdf.print_iteration_matrix(1, t1, changed_it1)
    
    pdf.set_font('helvetica', 'B', 8.2)
    pdf.set_text_color(15, 23, 42)
    pdf.cell(0, 4.5, 'Key Bellman-Ford Sample Calculations for Iteration 1:', new_x=XPos.LMARGIN, new_y=YPos.NEXT)
    
    calcs_it1 = [
        "Router A -> D: min{c(A,B)+D_B(D), c(A,C)+D_C(D)} = min{10+1, 9+16} = 11 (via B)",
        "Router A -> E: min{c(A,B)+D_B(E), c(A,C)+D_C(E)} = min{10+2, 9+inf} = 12 (via B)",
        "Router A -> F: min{c(A,B)+D_B(F), c(A,C)+D_C(F)} = min{10+inf, 9+9} = 18 (via C)",
        "Router B -> F: min{c(B,D)+D_D(F), c(B,E)+D_E(F)} = min{1+1, 2+17} = 2 (via D)",
        "Router B -> G: min{c(B,E)+D_E(G), c(B,D)+D_D(G)} = min{2+14, 1+inf} = 16 (via E)",
        "Router C -> D: min{direct=16, c(C,F)+D_F(D)} = min{16, 9+1} = 10 (via F)  [Improved!]",
        "Router D -> A: c(D,B) + D_B(A) = 1 + 10 = 11 (via B)",
        "Router D -> E: min{direct=6, c(D,B)+D_B(E)} = min{6, 1+2} = 3 (via B)    [Improved!]",
        "Router D -> G: c(D,E) + D_E(G) = 6 + 14 = 20 (via E)",
        "Router E -> D: min{direct=6, c(E,B)+D_B(D)} = min{6, 2+1} = 3 (via B)    [Improved!]",
        "Router E -> F: min{direct=17, c(E,D)+D_D(F)} = min{17, 6+1} = 7 (via D)  [Improved!]",
        "Router F -> B: c(F,D) + D_D(B) = 1 + 1 = 2 (via D)",
        "Router G -> B: c(G,E) + D_E(B) = 14 + 2 = 16 (via E)"
    ]
    pdf.print_calc_box(calcs_it1)
    
    # ---------------- PAGE 3 ----------------
    pdf.add_page()
    pdf.section_title('5. Iteration 2 -- Second Vector Exchange')
    pdf.print_note(
        "Routers exchange their Iteration 1 vectors. Newly discovered 2-hop paths propagate further.\n"
        "Yellow highlighted cells indicate 10 updated entries (e.g., A learns shorter route to F via B instead of C)."
    )
    
    t2 = copy.deepcopy(t1)
    changed_it2 = set()
    for u in nodes:
        for dest in nodes:
            if u == dest: continue
            min_c = t1[u][dest][0]
            best_hop = t1[u][dest][1]
            for v in neighbors[u]:
                cv = cost[(u, v)] + t1[v][dest][0]
                if cv < min_c:
                    min_c = cv
                    best_hop = v
            if min_c != t1[u][dest][0] or best_hop != t1[u][dest][1]:
                t2[u][dest] = (min_c, best_hop)
                changed_it2.add((u, dest))
                
    pdf.print_iteration_matrix(2, t2, changed_it2)
    
    pdf.set_font('helvetica', 'B', 8.2)
    pdf.set_text_color(15, 23, 42)
    pdf.cell(0, 4.5, 'Key Bellman-Ford Sample Calculations for Iteration 2:', new_x=XPos.LMARGIN, new_y=YPos.NEXT)
    
    calcs_it2 = [
        "Router A -> F: min{c(A,B)+D_B(F), c(A,C)+D_C(F)} = min{10+2, 9+9} = 12 (via B) [Improved from 18!]",
        "Router A -> G: c(A,B) + D_B(G) = 10 + 16 = 26 (via B) [New route to G discovered!]",
        "Router B -> C: min{direct=12, c(B,D)+D_D(C)} = min{12, 1+10} = 11 (via D) [Improved from 12!]",
        "Router C -> B: min{direct=12, c(C,F)+D_F(B)} = min{12, 9+2} = 11 (via F) [Improved from 12!]",
        "Router D -> G: min{c(D,E)+D_E(G), c(D,B)+D_B(G)} = min{6+14, 1+16} = 17 (via B) [Improved from 20!]",
        "Router E -> F: c(E,B) + D_B(F) = 2 + 2 = 4 (via B) [Improved from 7 via D!]",
        "Router F -> A: min{c(F,C)+D_C(A), c(F,D)+D_D(A)} = min{9+9, 1+11} = 12 (via D) [Improved from 18!]",
        "Router F -> E: c(F,D) + D_D(E) = 1 + 3 = 4 (via D) [Improved from 7 via D!]",
        "Router G -> A: c(G,E) + D_E(A) = 14 + 12 = 26 (via E) [New route to A discovered!]",
        "Router G -> D: c(G,E) + D_E(D) = 14 + 3 = 17 (via E) [Improved from 20 via E!]"
    ]
    pdf.print_calc_box(calcs_it2)
    
    # ---------------- PAGE 4 ----------------
    pdf.add_page()
    pdf.section_title('6. Iteration 3 -- Third Vector Exchange')
    pdf.print_note("4 entries updated: C and E discover improved path costs (13 via F/B), F and G improve costs to 18.")
    
    t3 = copy.deepcopy(t2)
    changed_it3 = set()
    for u in nodes:
        for dest in nodes:
            if u == dest: continue
            min_c = t2[u][dest][0]
            best_hop = t2[u][dest][1]
            for v in neighbors[u]:
                cv = cost[(u, v)] + t2[v][dest][0]
                if cv < min_c:
                    min_c = cv
                    best_hop = v
            if min_c != t2[u][dest][0] or best_hop != t2[u][dest][1]:
                t3[u][dest] = (min_c, best_hop)
                changed_it3.add((u, dest))
                
    pdf.print_iteration_matrix(3, t3, changed_it3)
    
    calcs_it3 = [
        "Router C -> E: c(C,F) + D_F(E) = 9 + 4 = 13 (via F) [Improved from 14 via B!]",
        "Router E -> C: c(E,B) + D_B(C) = 2 + 11 = 13 (via B) [Improved from 14 via B!]",
        "Router F -> G: min{direct=19, c(F,D)+D_D(G)} = min{19, 1+17} = 18 (via D) [Improved from 19!]",
        "Router G -> F: min{direct=19, c(G,E)+D_E(F)} = min{19, 14+4} = 18 (via E) [Improved from 19!]"
    ]
    pdf.print_calc_box(calcs_it3)
    
    pdf.section_title('7. Iteration 4 -- Fourth Vector Exchange')
    pdf.print_note("2 entries updated: C and G update their mutual distance to 27 using the newly refined vectors.")
    
    t4 = copy.deepcopy(t3)
    changed_it4 = set()
    for u in nodes:
        for dest in nodes:
            if u == dest: continue
            min_c = t3[u][dest][0]
            best_hop = t3[u][dest][1]
            for v in neighbors[u]:
                cv = cost[(u, v)] + t3[v][dest][0]
                if cv < min_c:
                    min_c = cv
                    best_hop = v
            if min_c != t3[u][dest][0] or best_hop != t3[u][dest][1]:
                t4[u][dest] = (min_c, best_hop)
                changed_it4.add((u, dest))
                
    pdf.print_iteration_matrix(4, t4, changed_it4)
    
    calcs_it4 = [
        "Router C -> G: c(C,F) + D_F(G) = 9 + 18 = 27 (via F) [Improved from 28 via F!]",
        "Router G -> C: c(G,E) + D_E(C) = 14 + 13 = 27 (via E) [Improved from 28 via F!]"
    ]
    pdf.print_calc_box(calcs_it4)

    # ---------------- PAGE 5 ----------------
    pdf.add_page()
    pdf.section_title('8. Iteration 5 -- Convergence Check & Termination')
    pdf.print_note(
        "In Iteration 5, all routers exchange distance vectors from Iteration 4.\n"
        "Evaluation: No cost or next-hop changes for any router in the network (0 updates).\n"
        "CONCLUSION: The Distance Vector Routing algorithm has reached a stable equilibrium (CONVERGED)."
    )
    
    # Convergence matrix (same as t4)
    pdf.print_iteration_matrix(5, t4, changed_cells=set())
    
    pdf.section_title('9. Final Stable Routing Tables for All Routers (A to G)')
    
    # 7 Individual Tables in 2 side-by-side or stacked clean format
    # Let's display each router's final table: Dest | Cost | Next Hop | Complete Path
    all_paths = {
        'A': {
            'A': (0, 'Local', 'A'),
            'B': (10, 'B', 'A -> B'),
            'C': (9, 'C', 'A -> C'),
            'D': (11, 'B', 'A -> B -> D'),
            'E': (12, 'B', 'A -> B -> E'),
            'F': (12, 'B', 'A -> B -> D -> F'),
            'G': (26, 'B', 'A -> B -> E -> G')
        },
        'B': {
            'A': (10, 'A', 'B -> A'),
            'B': (0, 'Local', 'B'),
            'C': (11, 'D', 'B -> D -> F -> C'),
            'D': (1, 'D', 'B -> D'),
            'E': (2, 'E', 'B -> E'),
            'F': (2, 'D', 'B -> D -> F'),
            'G': (16, 'E', 'B -> E -> G')
        },
        'C': {
            'A': (9, 'A', 'C -> A'),
            'B': (11, 'F', 'C -> F -> D -> B'),
            'C': (0, 'Local', 'C'),
            'D': (10, 'F', 'C -> F -> D'),
            'E': (13, 'F', 'C -> F -> D -> B -> E'),
            'F': (9, 'F', 'C -> F'),
            'G': (27, 'F', 'C -> F -> D -> B -> E -> G')
        },
        'D': {
            'A': (11, 'B', 'D -> B -> A'),
            'B': (1, 'B', 'D -> B'),
            'C': (10, 'F', 'D -> F -> C'),
            'D': (0, 'Local', 'D'),
            'E': (3, 'B', 'D -> B -> E'),
            'F': (1, 'F', 'D -> F'),
            'G': (17, 'B', 'D -> B -> E -> G')
        },
        'E': {
            'A': (12, 'B', 'E -> B -> A'),
            'B': (2, 'B', 'E -> B'),
            'C': (13, 'B', 'E -> B -> D -> F -> C'),
            'D': (3, 'B', 'E -> B -> D'),
            'E': (0, 'Local', 'E'),
            'F': (4, 'B', 'E -> B -> D -> F'),
            'G': (14, 'G', 'E -> G')
        },
        'F': {
            'A': (12, 'D', 'F -> D -> B -> A'),
            'B': (2, 'D', 'F -> D -> B'),
            'C': (9, 'C', 'F -> C'),
            'D': (1, 'D', 'F -> D'),
            'E': (4, 'D', 'F -> D -> B -> E'),
            'F': (0, 'Local', 'F'),
            'G': (18, 'D', 'F -> D -> B -> E -> G')
        },
        'G': {
            'A': (26, 'E', 'G -> E -> B -> A'),
            'B': (16, 'E', 'G -> E -> B'),
            'C': (27, 'E', 'G -> E -> B -> D -> F -> C'),
            'D': (17, 'E', 'G -> E -> B -> D'),
            'E': (14, 'E', 'G -> E'),
            'F': (18, 'E', 'G -> E -> B -> D -> F'),
            'G': (0, 'Local', 'G')
        }
    }
    
    # Print summary table of All-Pairs Shortest Paths
    pdf.set_fill_color(30, 58, 138)
    pdf.set_text_color(255, 255, 255)
    pdf.set_font('helvetica', 'B', 7.8)
    pdf.cell(16, 4.6, 'Source', border=1, fill=True, align='C')
    pdf.cell(16, 4.6, 'Dest', border=1, fill=True, align='C')
    pdf.cell(16, 4.6, 'Cost', border=1, fill=True, align='C')
    pdf.cell(20, 4.6, 'Next Hop', border=1, fill=True, align='C')
    pdf.cell(118, 4.6, 'Optimal Shortest Path', border=1, fill=True, align='L')
    pdf.ln()
    
    # Print for select key representative sources or all
    pdf.set_font('helvetica', '', 7.2)
    alt = False
    for src in ['A', 'B', 'C', 'D', 'E', 'F', 'G']:
        for dst in ['A', 'B', 'C', 'D', 'E', 'F', 'G']:
            if src == dst: continue
            c, nh, p = all_paths[src][dst]
            pdf.set_fill_color(248, 250, 252 if alt else 255)
            alt = not alt
            pdf.set_font('helvetica', 'B', 7.2)
            pdf.cell(16, 4.0, f'Router {src}', border=1, fill=True, align='C')
            pdf.cell(16, 4.0, f'Router {dst}', border=1, fill=True, align='C')
            pdf.set_text_color(180, 20, 30)
            pdf.cell(16, 4.0, str(c), border=1, fill=True, align='C')
            pdf.set_text_color(15, 23, 42)
            pdf.cell(20, 4.0, nh, border=1, fill=True, align='C')
            pdf.set_font('courier', '', 7.0)
            pdf.cell(118, 4.0, f' {p}', border=1, fill=True, align='L')
            pdf.ln()
            
    pdf.output(output_path)
    print(f"Generated PDF: {output_path}")

if __name__ == '__main__':
    out = r'c:\Xampp Main\htdocs\unified-ambulance-system\Distance_Vector_Routing_Assignment_0802410205101081.pdf'
    generate_assignment_pdf(out)
